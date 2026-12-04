<?php

namespace Tests\Feature;

use App\Support\Quiz;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Exámenes tipo Google Forms: validación, calificación automática y vista del alumno (sin base de datos). */
class QuizTest extends TestCase
{
    private function questions(): array
    {
        return Quiz::normalize([
            ['id' => 'sec1', 'type' => 'section', 'title' => 'Parte 1'],
            ['id' => 'q1', 'type' => 'multiple', 'title' => '¿Capital de México?', 'points' => 2, 'required' => true,
                'options' => [['id' => 'a', 'label' => 'CDMX'], ['id' => 'b', 'label' => 'Puebla']], 'correct' => ['a']],
            ['id' => 'q2', 'type' => 'checkbox', 'title' => 'Números pares', 'points' => 2,
                'options' => [['id' => 'x', 'label' => '2'], ['id' => 'y', 'label' => '3'], ['id' => 'z', 'label' => '4']], 'correct' => ['x', 'z']],
            ['id' => 'q3', 'type' => 'truefalse', 'title' => 'El agua hierve a 100 °C', 'points' => 1, 'correct' => ['v']],
            ['id' => 'q4', 'type' => 'short', 'title' => 'Proceso de las plantas', 'points' => 3, 'accepted' => ['Fotosíntesis']],
            ['id' => 'q5', 'type' => 'paragraph', 'title' => 'Explica', 'points' => 2],
            ['id' => 'q6', 'type' => 'scale', 'title' => '¿Qué tan fácil?', 'points' => 5, 'scale' => ['min' => 1, 'max' => 5]],
        ]);
    }

    public function test_normaliza_y_suma_puntos(): void
    {
        $q = $this->questions();
        $this->assertCount(7, $q);
        $this->assertSame(10.0, Quiz::maxScore($q));            // la escala no suma
        $this->assertSame(6, Quiz::count($q));                  // la sección no cuenta
        $this->assertSame(['v'], $q[3]['correct']);
        $this->assertTrue(Quiz::hasManual($q));
    }

    public function test_exige_respuesta_correcta_y_opciones(): void
    {
        $this->expectException(ValidationException::class);
        Quiz::normalize([['type' => 'multiple', 'title' => 'Sin clave', 'points' => 1, 'options' => ['A', 'B']]]);
    }

    public function test_exige_puntos(): void
    {
        $this->expectException(ValidationException::class);
        Quiz::normalize([['type' => 'paragraph', 'title' => 'Opinión', 'points' => 0]]);
    }

    public function test_califica_automaticamente_y_deja_pendiente_lo_manual(): void
    {
        $q = $this->questions();
        $answers = Quiz::cleanAnswers($q, [
            'q1' => 'a', 'q2' => ['z', 'x'], 'q3' => 'f', 'q4' => '  fotosintesis ', 'q5' => 'Porque…', 'q6' => '4', 'zz' => 'ignorada',
        ]);
        $this->assertArrayNotHasKey('zz', $answers);
        [$scores, $pending] = Quiz::grade($q, $answers);
        $this->assertSame(2.0, $scores['q1']);
        $this->assertSame(2.0, $scores['q2']);
        $this->assertSame(0.0, $scores['q3']);
        $this->assertSame(3.0, $scores['q4']);                 // sin importar mayúsculas ni acentos
        $this->assertNull($scores['q5']);                       // párrafo: lo revisa el docente
        $this->assertArrayNotHasKey('q6', $scores);
        $this->assertTrue($pending);
        $this->assertSame(7.0, Quiz::total($scores));

        // Con los puntos del docente ya no queda pendiente
        [$scores, $pending] = Quiz::grade($q, $answers, ['q5' => 1.5]);
        $this->assertFalse($pending);
        $this->assertSame(8.5, Quiz::total($scores));
    }

    public function test_casillas_exigen_exactamente_las_correctas(): void
    {
        $q = $this->questions();
        [$scores] = Quiz::grade($q, Quiz::cleanAnswers($q, ['q2' => ['x']]));
        $this->assertSame(0.0, $scores['q2']);
    }

    public function test_el_alumno_no_recibe_la_clave_y_el_orden_es_estable(): void
    {
        $q = $this->questions();
        $settings = Quiz::settings(['shuffle_questions' => true, 'shuffle_options' => true]);
        $a = Quiz::forStudent($q, $settings, 7);
        foreach ($a as $item) {
            $this->assertArrayNotHasKey('correct', $item);
            $this->assertArrayNotHasKey('accepted', $item);
        }
        $this->assertSame('section', $a[0]['type']);           // la sección se queda en su lugar
        $this->assertSame(array_column($a, 'id'), array_column(Quiz::forStudent($q, $settings, 7), 'id'));
        $this->assertArrayHasKey('correct', Quiz::forStudent($q, $settings, 7, true)[1]);
    }

    public function test_respuesta_numerica_y_archivo(): void
    {
        $q = Quiz::normalize([
            ['id' => 'n1', 'type' => 'number', 'title' => 'Raíz de 2', 'points' => 2, 'answer' => '1.41', 'tolerance' => '0,01'],
            ['id' => 'f1', 'type' => 'file', 'title' => 'Sube tu mapa', 'points' => 3, 'max_files' => 9],
        ]);
        $this->assertSame(5, $q[1]['max_files']);
        $this->assertTrue(Quiz::isManual($q[1]));
        $this->assertFalse(Quiz::isManual($q[0]));

        // El alumno no puede inventar archivos: solo cuentan los que guardó el servidor
        $answers = Quiz::cleanAnswers($q, ['n1' => '1,415', 'f1' => [['path' => '../otro.pdf']]]);
        $this->assertArrayNotHasKey('f1', $answers);
        $answers = Quiz::withFiles($q, $answers, ['f1' => [['path' => 'x/mapa.pdf', 'name' => 'mapa.pdf', 'size' => 10]]]);
        [$scores, $pending] = Quiz::grade($q, $answers);
        $this->assertSame(2.0, $scores['n1']);
        $this->assertNull($scores['f1']);
        $this->assertTrue($pending);
        [$scores] = Quiz::grade($q, ['n1' => 1.5]);
        $this->assertSame(0.0, $scores['n1']);
        $this->assertSame(0.0, $scores['f1']);                 // sin archivo: 0
        $this->assertArrayNotHasKey('answer', Quiz::forStudent($q, Quiz::settings([]), 1)[0]);
    }

    public function test_obligatorias_y_ajustes(): void
    {
        $q = $this->questions();
        $this->assertSame(['¿Capital de México?'], Quiz::missingRequired($q, []));
        $s = Quiz::settings(['time_limit' => 0, 'release' => 'otro']);
        $this->assertNull($s['time_limit']);
        $this->assertSame('inmediato', $s['release']);
    }
}
