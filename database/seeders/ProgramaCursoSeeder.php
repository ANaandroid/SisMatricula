<?php

namespace Database\Seeders;

use App\Models\Curso;
use App\Models\Programa;
use Illuminate\Database\Seeder;

/** Los 5 programas del IESTP-ESPINAR y un plan de estudios de 6 ciclos (RB-08). */
class ProgramaCursoSeeder extends Seeder
{
    public function run(): void
    {
        $apsti = [
            1 => ['Fundamentos de programación', 'Arquitectura de computadoras', 'Ofimática', 'Comunicación oral', 'Matemática aplicada', 'Inglés básico'],
            2 => ['Base de datos I', 'Redes de computadoras I', 'Sistemas operativos I', 'Programación orientada a objetos', 'Comunicación efectiva', 'Estadística'],
            3 => ['Desarrollo de aplicaciones web', 'Base de datos II', 'Sistemas operativos II', 'Seguridad informática', 'Inglés técnico', 'Arquitectura de plataformas'],
            4 => ['Redes de computadoras II', 'Desarrollo móvil', 'Virtualización', 'Gestión de servicios TI', 'Ética profesional', 'Innovación tecnológica'],
            5 => ['Arquitectura y programación web', 'Computación en la nube', 'Administración de servidores', 'Auditoría de sistemas', 'Emprendimiento', 'Investigación tecnológica'],
            6 => ['Proyecto integrador', 'Ciberseguridad aplicada', 'Soporte de infraestructura', 'Gestión de proyectos TI', 'Experiencias formativas', 'Solución de problemas'],
        ];

        $programas = [
            'Producción Agropecuaria',
            'Mecánica de Producción Industrial',
            'Electrónica Industrial',
            'Operaciones Mineras',
            'Arquitectura de Plataformas y Servicios de Tecnologías de la Información',
        ];

        foreach ($programas as $nombre) {
            $programa = Programa::firstOrCreate(['nombre' => $nombre], ['duracion_ciclos' => 6, 'estado' => true]);
            $esApsti = str_starts_with($nombre, 'Arquitectura');

            for ($ciclo = 1; $ciclo <= 6; $ciclo++) {
                $nombres = $esApsti ? $apsti[$ciclo] : array_map(fn ($i) => "Unidad didáctica {$ciclo}.{$i}", range(1, 6));
                foreach ($nombres as $i => $curso) {
                    Curso::firstOrCreate(
                        ['programa_id' => $programa->id, 'nombre' => $curso],
                        ['ciclo' => $ciclo, 'creditos' => $i < 2 ? 4 : 3, 'horas' => $i < 2 ? 5 : 4, 'estado' => true],
                    );
                }
            }
        }
    }
}
