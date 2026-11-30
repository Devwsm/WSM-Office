<?php

namespace Tests\Feature\Owner;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Manajemen karyawan oleh Owner: daftar + filter, tambah, edit, nonaktifkan, dan aktifkan
 * kembali akun (termasuk validasi dan aturan email/atasan).
 */
class EmployeeManagementTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        Storage::fake('local');
        $this->p = $this->company();
    }

    private function employeePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Baru',
            'email' => 'budi.baru@wsm.local',
            'password' => 'rahasia123',
            'role' => 'karyawan',
            'manager_id' => $this->p['manajer']->id,
            'division' => 'Creative',
            'job_title' => 'Editor',
            'join_date' => '2026-09-01',
            'annual_leave_entitlement' => 12,
            'birth_date' => '1999-05-20',
            'salary_base' => 5500000,
            'target_hours_per_day' => 8,
            'flat_overtime_rate' => 35000,
        ], $overrides);
    }

    public function test_employee_list_filters_by_search_role_and_inactive_status(): void
    {
        $this->p['gepeng']->delete();
        $owner = $this->actingAs($this->p['owner']);

        $owner->get(route('owner.employees.index'))
            ->assertOk()
            ->assertViewHas('employees', fn($e) => $e->total() === 4 && ! $e->pluck('id')->contains($this->p['gepeng']->id));

        $owner->get(route('owner.employees.index', ['nonaktif' => 1]))
            ->assertViewHas('employees', fn($e) => $e->total() === 1 && $e->first()->is($this->p['gepeng']));

        $owner->get(route('owner.employees.index', ['role' => 'hrd']))
            ->assertViewHas('employees', fn($e) => $e->total() === 1 && $e->first()->is($this->p['hrd']));

        $owner->get(route('owner.employees.index', ['q' => 'kanaya']))
            ->assertViewHas('employees', fn($e) => $e->total() === 1 && $e->first()->is($this->p['manajer']));

        $owner->get(route('owner.employees.index', ['q' => 'wsm.local']))
            ->assertViewHas('employees', fn($e) => $e->total() === 4);
    }

    public function test_owner_can_create_an_employee_who_can_then_log_in(): void
    {
        $this->actingAs($this->p['owner'])->get(route('owner.employees.create'))->assertOk();

        $this->post(route('owner.employees.store'), $this->employeePayload())
            ->assertRedirect(route('owner.employees.index'))
            ->assertSessionHas('status', 'Karyawan baru berhasil ditambahkan.');

        $new = User::where('email', 'budi.baru@wsm.local')->firstOrFail();
        $this->assertSame('karyawan', $new->role);
        $this->assertSame($this->p['manajer']->id, $new->manager_id);
        $this->assertSame('Creative', $new->division);
        $this->assertEquals(5500000, $new->salary_base);
        $this->assertNotSame('rahasia123', $new->password, 'Password harus di-hash.');
        $this->assertTrue(Hash::check('rahasia123', $new->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'Karyawan ditambahkan', 'actor_id' => $this->p['owner']->id]);

        $this->post('/logout');
        $this->post('/login', ['email' => 'budi.baru@wsm.local', 'password' => 'rahasia123'])
            ->assertRedirect(route('employee.home'));
        $this->assertAuthenticatedAs($new);
    }

    public function test_create_employee_validation(): void
    {
        $owner = $this->actingAs($this->p['owner']);
        $post = fn(array $o) => $owner->post(route('owner.employees.store'), $this->employeePayload($o));

        $post(['email' => 'kanaya@wsm.local'])->assertSessionHasErrors(['email' => 'Email ini sudah dipakai user lain.']);
        $post(['email' => 'bukan-email'])->assertSessionHasErrors('email');
        $post(['password' => 'pendek'])->assertSessionHasErrors('password');
        $post(['name' => ''])->assertSessionHasErrors('name');
        $post(['role' => 'presiden'])->assertSessionHasErrors('role');
        $post(['manager_id' => 9999])->assertSessionHasErrors(['manager_id' => 'Atasan yang dipilih tidak valid.']);
        $post(['annual_leave_entitlement' => 61])->assertSessionHasErrors('annual_leave_entitlement');
        $post(['target_hours_per_day' => 0])->assertSessionHasErrors('target_hours_per_day');
        $post(['salary_base' => -1])->assertSessionHasErrors('salary_base');
        $post(['join_date' => 'kemarin'])->assertSessionHasErrors('join_date');
        // Tanggal lahir di masa depan (salah ketik tahun) ditolak — bukan bug, lihat catatan proyek.
        $post(['birth_date' => '2099-01-01'])->assertSessionHasErrors('birth_date');

        $this->assertSame(5, User::count());
    }

    public function test_optional_fields_can_be_left_empty(): void
    {
        $this->actingAs($this->p['owner'])->post(route('owner.employees.store'), [
            'name' => 'Minimal',
            'email' => 'minimal@wsm.local',
            'password' => 'rahasia123',
            'role' => 'karyawan',
        ])->assertRedirect(route('owner.employees.index'));

        $this->assertNull(User::where('email', 'minimal@wsm.local')->firstOrFail()->manager_id);
    }

    public function test_email_of_a_deactivated_account_cannot_be_reused(): void
    {
        $this->p['gepeng']->delete();

        $this->actingAs($this->p['owner'])
            ->post(route('owner.employees.store'), $this->employeePayload(['email' => 'gepeng@wsm.local']))
            ->assertSessionHasErrors('email');
    }

    public function test_edit_keeps_password_when_blank_and_changes_role_and_manager(): void
    {
        $oldHash = $this->p['gepeng']->password;

        $this->actingAs($this->p['owner'])->get(route('owner.employees.edit', $this->p['gepeng']))->assertOk();

        $this->patch(route('owner.employees.update', $this->p['gepeng']), $this->employeePayload([
            'name' => 'Gepeng Senior',
            'email' => 'gepeng@wsm.local',
            'password' => '',
            'role' => 'manajer',
            'manager_id' => $this->p['owner']->id,
        ]))->assertRedirect(route('owner.employees.index'))->assertSessionHas('status');

        $gepeng = $this->p['gepeng']->fresh();
        $this->assertSame('Gepeng Senior', $gepeng->name);
        $this->assertSame('manajer', $gepeng->role);
        $this->assertSame($this->p['owner']->id, $gepeng->manager_id);
        $this->assertSame($oldHash, $gepeng->password, 'Password kosong berarti tidak berubah.');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Karyawan diperbarui']);
    }

    public function test_edit_with_a_new_password_changes_it(): void
    {
        $this->actingAs($this->p['owner'])->patch(route('owner.employees.update', $this->p['gepeng']), $this->employeePayload([
            'email' => 'gepeng@wsm.local',
            'password' => 'passwordbaru99',
        ]))->assertRedirect(route('owner.employees.index'));

        $this->assertTrue(Hash::check('passwordbaru99', $this->p['gepeng']->fresh()->password));
    }

    public function test_edit_validation_email_unique_ignores_self_and_manager_cannot_be_self(): void
    {
        $owner = $this->actingAs($this->p['owner']);
        $url = route('owner.employees.update', $this->p['gepeng']);

        // Email sendiri boleh tetap sama.
        $owner->patch($url, $this->employeePayload(['email' => 'gepeng@wsm.local', 'password' => '']))
            ->assertSessionHasNoErrors();

        // Email orang lain ditolak.
        $owner->patch($url, $this->employeePayload(['email' => 'aldora@wsm.local', 'password' => '']))
            ->assertSessionHasErrors('email');

        $owner->patch($url, $this->employeePayload(['email' => 'gepeng@wsm.local', 'password' => '', 'manager_id' => $this->p['gepeng']->id]))
            ->assertSessionHasErrors(['manager_id' => 'Karyawan tidak bisa jadi atasannya sendiri.']);

        $owner->patch($url, $this->employeePayload(['email' => 'gepeng@wsm.local', 'password' => 'pendek']))
            ->assertSessionHasErrors('password');
    }

    public function test_owner_cannot_deactivate_own_account(): void
    {
        $this->actingAs($this->p['owner'])->delete(route('owner.employees.destroy', $this->p['owner']))
            ->assertSessionHas('error', 'Tidak bisa menonaktifkan akun sendiri.');

        $this->assertNotSoftDeleted($this->p['owner']);
    }

    public function test_deactivating_blocks_login_reparents_subordinates_and_logs_it(): void
    {
        $manajer = $this->p['manajer'];

        $this->actingAs($this->p['owner'])->delete(route('owner.employees.destroy', $manajer))
            ->assertSessionHas('status', 'Kanaya dinonaktifkan.');

        $this->assertSoftDeleted($manajer);
        // Bawahan Kanaya naik ke atasan Kanaya (Owner), tidak menggantung ke akun nonaktif.
        $this->assertSame($this->p['owner']->id, $this->p['aldora']->fresh()->manager_id);
        $this->assertSame($this->p['owner']->id, $this->p['gepeng']->fresh()->manager_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Karyawan dinonaktifkan']);

        $this->post('/logout');
        $this->post('/login', ['email' => 'kanaya@wsm.local', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_restoring_an_account_lets_the_user_log_in_again(): void
    {
        $this->p['gepeng']->delete();

        $this->actingAs($this->p['owner'])->post(route('owner.employees.restore', $this->p['gepeng']->id))
            ->assertSessionHas('status', 'Gepeng diaktifkan kembali.');

        $this->assertNotSoftDeleted($this->p['gepeng']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Karyawan diaktifkan kembali']);

        $this->post('/logout');
        $this->post('/login', ['email' => 'gepeng@wsm.local', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($this->p['gepeng']);
    }

    public function test_restoring_an_active_or_unknown_account_returns_404(): void
    {
        $owner = $this->actingAs($this->p['owner']);

        $owner->post(route('owner.employees.restore', $this->p['aldora']->id))->assertNotFound();
        $owner->post(route('owner.employees.restore', 9999))->assertNotFound();
    }
}
