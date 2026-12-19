<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Upload maskot attendance sendiri (Profile -> Maskot Attendance).
 * Batas 2 MB dan hanya JPG/PNG/WebP. PNG/WebP transparan paling cocok
 * karena maskot tampil di atas kartu berwarna. Dimensi dibatasi supaya
 * gambar raksasa tidak membebani HP.
 */
class UpdateMascotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mascot' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=80,min_height=80,max_width=4000,max_height=4000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'mascot.required' => 'Pilih gambar maskot dulu.',
            'mascot.image' => 'File harus berupa gambar.',
            'mascot.mimes' => 'Maskot harus berformat JPG, PNG, atau WebP.',
            'mascot.max' => 'Ukuran maskot maksimal 2 MB.',
            'mascot.uploaded' => 'Maskot gagal diunggah. Coba gambar yang ukurannya lebih kecil (maksimal 2 MB).',
            'mascot.dimensions' => 'Ukuran gambar minimal 80x80 piksel dan maksimal 4000x4000 piksel.',
        ];
    }
}