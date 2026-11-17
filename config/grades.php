<?php

/*
 * Grados: bandas de dificultad para colorear el grado (fácil → élite).
 * Cada valor es la dificultad mínima (columna grades.difficulty) desde la que empieza la banda;
 * por debajo de "medium" es "easy". La escala de cada disciplina está en database/seeders/GradeSeeder.php.
 */
return [

    'bands' => [
        // V3 · V6 · V10 (Font 6A · 7A · 7C+)
        'boulder' => ['medium' => 50, 'hard' => 80, 'elite' => 120],
        // 5.10a · 5.12a · 5.14a (Francés 6a · 7a+ · 8b+)
        'route' => ['medium' => 110, 'hard' => 190, 'elite' => 270],
    ],

    'band_labels' => [
        'easy' => 'Fácil',
        'medium' => 'Intermedio',
        'hard' => 'Difícil',
        'elite' => 'Élite',
    ],

];
