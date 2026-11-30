<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * ContactMessageController (Owner)
 * ---------------------------------------------------------------------
 * Fase 1 (susulan, 2026-09-13) — halaman baca pesan dari form Kontak
 * publik. Gate `role:owner` (sama grup route `owner.*` lainnya) —
 * SENGAJA belum permission-based lewat `dashboard_access`, ini cuma
 * pintu pertama (Owner lihat & tandai baca), belum ada keputusan mau
 * didelegasikan ke modul mana kalau nanti perlu staf lain yang pegang.
 *
 * 2026-11-30 — pesan bisa dihapus permanen (popup konfirmasi di view) dan
 * penghapusannya dicatat ke Audit Log. Isi pesan & email pengirim sengaja
 * TIDAK ikut ditulis ke log (data pribadi orang luar); cukup nama + waktu kirim.
 * ---------------------------------------------------------------------
 */
class ContactMessageController extends Controller
{
    public function index()
    {
        $messages = ContactMessage::query()->latest()->paginate(20);

        return view('owner.contact-messages.index', [
            'messages' => $messages,
        ]);
    }

    public function markRead(ContactMessage $contactMessage)
    {
        $contactMessage->markRead();

        return back()->with('status', 'Pesan dari ' . $contactMessage->name . ' ditandai sudah dibaca.');
    }

    public function destroy(Request $request, ContactMessage $contactMessage)
    {
        $name = Str::limit(trim($contactMessage->name), 60);
        $sentAt = $contactMessage->created_at->translatedFormat('d M Y, H:i');
        $wasUnread = $contactMessage->status === 'baru';

        $contactMessage->delete();

        AuditLog::record(
            'Pesan kontak dihapus',
            sprintf(
                'Pesan kontak dari %s (dikirim %s%s) dihapus oleh %s.',
                $name,
                $sentAt,
                $wasUnread ? ', belum dibaca' : '',
                $request->user()->name,
            ),
            $request->user(),
        );

        return redirect()->route('owner.contact-messages.index')
            ->with('status', 'Pesan dari ' . $name . ' dihapus.');
    }
}