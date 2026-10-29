<?php

return [

    'after_or_equal' => 'El campo :attribute debe ser una fecha posterior o igual a :date.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'email' => 'El campo :attribute debe ser un correo electrónico válido.',
    'enum' => 'El valor seleccionado para :attribute no es válido.',
    'in' => 'El valor seleccionado para :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe superar los :max caracteres.',
    ],
    'min' => [
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'regex' => 'El formato del campo :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'El valor de :attribute ya está en uso.',

    'password' => [
        'letters' => 'La :attribute debe contener al menos una letra.',
        'mixed' => 'La :attribute debe contener mayúsculas y minúsculas.',
        'numbers' => 'La :attribute debe contener al menos un número.',
        'symbols' => 'La :attribute debe contener al menos un símbolo.',
        'uncompromised' => 'La :attribute aparece en una filtración de datos. Elija otra.',
    ],

    'custom' => [],

    'attributes' => [
        'name' => 'nombre',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'role' => 'rol',
        'is_active' => 'estado',
        'document_type' => 'tipo de documento',
        'document_number' => 'número de documento',
        'contact_name' => 'nombre de contacto',
        'phone' => 'teléfono',
        'address' => 'dirección',
        'notes' => 'notas',
        'description' => 'descripción',
        'search' => 'búsqueda',
        'page' => 'página',
        'per_page' => 'registros por página',
        'user_id' => 'usuario',
        'action' => 'acción',
        'entity_type' => 'entidad',
        'entity_id' => 'identificador de la entidad',
        'from' => 'fecha inicial',
        'to' => 'fecha final',
    ],

];
