<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use RuntimeException;

/**
 * POST /api/v1/eu/foto: nova foto de perfil (multipart, campo `foto`).
 */
final class FotoPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'foto' => [
                'required',
                File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(15 * 1024)
                    ->dimensions(Rule::dimensions()->minWidth(200)->minHeight(200)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.required' => 'Escolha uma foto.',
            'foto.image' => 'Envie uma foto em JPG, PNG ou WebP.',
            'foto.mimes' => 'Envie uma foto em JPG, PNG ou WebP.',
            'foto.max' => 'A foto pode ter no máximo 15 MB.',
            'foto.dimensions' => 'A foto precisa ter pelo menos 200 × 200 pixels.',
        ];
    }

    public function foto(): UploadedFile
    {
        $arquivo = $this->file('foto');

        return $arquivo instanceof UploadedFile ? $arquivo : throw new RuntimeException('Foto não enviada.');
    }
}
