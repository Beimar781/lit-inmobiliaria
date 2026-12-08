<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** CU32: valida el mensaje del visitante. Responde siempre en JSON. */
class AsistenteMensajeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $mensaje = $this->input('mensaje');

        if (is_string($mensaje)) {
            $this->merge(['mensaje' => trim(strip_tags($mensaje))]);
        }
    }

    public function rules(): array
    {
        return ['mensaje' => ['bail', 'required', 'string', 'max:' . (int) config('asistente.longitud_maxima')]];
    }

    public function messages(): array
    {
        return [
            'mensaje.required' => Plantillas::VACIO,
            'mensaje.string' => Plantillas::VACIO,
            'mensaje.max' => Plantillas::LARGO,
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $mensaje = $validator->errors()->first('mensaje');

        throw new HttpResponseException(response()->json([
            'message' => $mensaje,
            'errors' => $validator->errors()->toArray(),
        ], 422));
    }
}
