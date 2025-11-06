<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SectionsController extends Controller
{
    private array $sections = [
        'aprende-tablas' => ['title' => 'Aprende la tabla jugando', 'desc' => 'Practica multiplicaciones con sesiones rápidas y divertidas.'],
        'necesitas-clases' => ['title' => '¿Necesitas clases?', 'desc' => 'Clases personalizadas según tu nivel y objetivos.'],
        'apoyo-escolar' => ['title' => 'Apoyo escolar', 'desc' => 'Refuerzos académicos, tareas y preparación.'],
        'programacion' => ['title' => 'Clases de programación', 'desc' => 'Aprende a programar desde cero o mejora tus habilidades.'],
        'preuniversitarios' => ['title' => 'Clases preuniversitarios', 'desc' => 'Prepárate para tus exámenes de ingreso.'],
        'robotica' => ['title' => 'Clases de robótica', 'desc' => 'Proyectos y fundamentos de robótica educativa.'],
        'contenido-redes' => ['title' => 'Creación de contenido para redes', 'desc' => 'Técnicas y herramientas para crear contenido atractivo.'],
        'ajedrez' => ['title' => 'Ajedrez', 'desc' => 'Estrategias, tácticas y práctica guiada.'],
        'becas-cre' => ['title' => 'Becas CRE', 'desc' => 'Información y preparación para becas.'],
        'tareas' => ['title' => 'Resolución de prácticos o tareas', 'desc' => 'Acompañamiento para resolver prácticos y tareas.'],
        'dibujos' => ['title' => 'Dibujos', 'desc' => 'Cursos y retos de dibujo creativo.'],
        'proyectos-robotica' => ['title' => 'Proyectos de robótica', 'desc' => 'Desarrolla proyectos prácticos paso a paso.'],
        'experimentos' => ['title' => 'Experimentos', 'desc' => 'Experimentos entretenidos y educativos.'],
        'bth' => ['title' => 'BTH (Bachiller Técnico Humanístico)', 'desc' => 'Apoyo y recursos para el BTH.'],
    ];

    public function show(string $slug)
    {
        abort_unless(array_key_exists($slug, $this->sections), 404);
        $section = (object) array_merge(['slug' => $slug], $this->sections[$slug]);
        return view('sections.show', compact('section'));
    }
}
