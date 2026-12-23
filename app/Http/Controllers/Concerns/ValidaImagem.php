<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ValidaImagem
{
    /**
     * Aceita somente imagens jpg, png ou webp, conferindo o conteúdo do
     * arquivo (mimes) e a extensão enviada pelo usuário (extensions).
     */
    protected function validaImagem(Request $request, bool $obrigatoria): void
    {
        $request->validate([
            'imagem' => [
                $obrigatoria ? 'required' : 'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
            ],
        ], [
            'imagem.*' => 'Envie uma imagem válida nos formatos JPG, PNG ou WEBP.',
        ]);
    }
}
