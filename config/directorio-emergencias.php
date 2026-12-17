<?php

$carreteras = 'https://www.gob.mx/sict/prensa/activa-sict-campana-de-seguridad-en-carreteras-federales';
$alertaAmber = 'https://www.aefcm.gob.mx/normateca/disposiciones_normativas/DGPPEE/archivos-2024/guia-operativa-basica-especial-adultos-publicas-2024.pdf#page=79';
$municipio = 'https://neza.gob.mx/';

return [
    'principal' => [
        'nombre' => 'Emergencias nacionales',
        'descripcion' => 'Auxilio inmediato para urgencias médicas, bomberos, Protección Civil y seguridad pública en México.',
        'icono' => 'heart',
        'fuente' => 'https://edomex.gob.mx/emergencias_911',
        'telefonos' => [['numero' => '911', 'marcacion' => '911']],
    ],
    'niveles' => [
        'Federal – México' => [
            [
                'nombre' => 'Denuncia anónima',
                'descripcion' => 'Canal para denunciar de forma anónima hechos que requieren investigación.',
                'icono' => 'escudo',
                'fuente' => 'https://www.gob.mx/sspc/es/articulos/sabes-cual-es-la-diferencia-entre-los-numeros-088-089-y-911?idiom=es',
                'telefonos' => [['numero' => '089', 'marcacion' => '089']],
            ],
            [
                'nombre' => 'Guardia Nacional',
                'descripcion' => 'Atención ciudadana y reportes de incidentes en carreteras federales.',
                'icono' => 'escudo',
                'fuente' => $carreteras,
                'telefonos' => [['numero' => '088', 'marcacion' => '088']],
            ],
            [
                'nombre' => 'CAPUFE',
                'descripcion' => 'Auxilio vial en las autopistas operadas por Caminos y Puentes Federales.',
                'icono' => 'pin',
                'fuente' => 'https://www.gob.mx/capufe/articulos/quien-te-auxilia-durante-tu-viaje-por-carretera?idiom=es',
                'telefonos' => [['numero' => '074', 'marcacion' => '074']],
            ],
            [
                'nombre' => 'Ángeles Verdes',
                'descripcion' => 'Auxilio mecánico y orientación en las principales carreteras de México.',
                'icono' => 'pin',
                'fuente' => 'https://www.gob.mx/cms/uploads/attachment/file/1118602/PAISANO-NOV-2026-ESPA_OL-DIGITAL-VERTICAL.pdf#page=14',
                'telefonos' => [['numero' => '078', 'marcacion' => '078']],
            ],
            [
                'nombre' => 'Cruz Roja Mexicana',
                'descripcion' => 'Contacto de Cruz Roja publicado por el Gobierno de la Ciudad de México.',
                'icono' => 'heart',
                'fuente' => 'https://prosoc.cdmx.gob.mx/storage/app/media/uploaded-files/plan-familiar-2024-1.pdf#page=2',
                'telefonos' => [['numero' => '55 5395 1111', 'marcacion' => '+525553951111']],
            ],
            [
                'nombre' => 'Alerta AMBER México',
                'descripcion' => 'Programa nacional de búsqueda de niñas, niños y adolescentes.',
                'icono' => 'familia',
                'fuente' => $alertaAmber,
                'telefonos' => [
                    ['numero' => '800 008 5400', 'marcacion' => '+528000085400'],
                    ['numero' => '55 5346 2516', 'marcacion' => '+525553462516'],
                ],
            ],
        ],
        'Estatal – Estado de México' => [
            [
                'nombre' => 'Fiscalía – Odisea',
                'descripcion' => 'Atención para la búsqueda y localización de personas desaparecidas o no localizadas.',
                'icono' => 'search',
                'fuente' => 'https://fgjem.edomex.gob.mx/sites/fgjem.edomex.gob.mx/files/files/Acciones%20FGJEM/Violencia%20G%C3%A9nero/Personas%20Desaparecidas.pdf#page=1',
                'telefonos' => [
                    ['numero' => '722 283 2012', 'marcacion' => '+527222832012'],
                    ['numero' => '722 283 2100', 'marcacion' => '+527222832100'],
                ],
            ],
            [
                'nombre' => 'COBUPEM',
                'descripcion' => 'Comisión de Búsqueda de Personas del Estado de México.',
                'icono' => 'search',
                'fuente' => 'https://cobupem.edomex.gob.mx/contactanos',
                'telefonos' => [
                    ['numero' => '800 216 0361', 'marcacion' => '+528002160361'],
                    ['numero' => '800 509 0927', 'marcacion' => '+528005090927'],
                ],
            ],
            [
                'nombre' => 'Línea Sin Violencia',
                'descripcion' => 'Atención psicológica y asesoría jurídica para mujeres en situación de violencia.',
                'icono' => 'heart',
                'fuente' => 'https://edomex.gob.mx/eliminacion-violencia-contra-mujeres',
                'telefonos' => [['numero' => '800 108 4053', 'marcacion' => '+528001084053']],
            ],
            [
                'nombre' => 'LOCATEL Estado de México',
                'descripcion' => 'Orientación para la localización de personas extraviadas, accidentadas o detenidas.',
                'icono' => 'search',
                'fuente' => 'https://legislacion.edomex.gob.mx/sites/legislacion.edomex.gob.mx/files/files/pdf/gct/2024/diciembre/dic101/dic101b.pdf#page=4',
                'telefonos' => [
                    ['numero' => '722 214 2425', 'marcacion' => '+527222142425'],
                    ['numero' => '722 167 8808', 'marcacion' => '+527221678808'],
                ],
            ],
            [
                'nombre' => 'Protección Civil del Estado de México',
                'descripcion' => 'Contacto de la Coordinación General de Protección Civil y Gestión Integral del Riesgo.',
                'icono' => 'escudo',
                'fuente' => 'https://cgproteccioncivil.edomex.gob.mx/sites/cgproteccioncivil.edomex.gob.mx/files/files/Que%20hacer/Programas2026/SISMOS-2026.pdf#page=49',
                'telefonos' => [['numero' => '722 214 2692', 'marcacion' => '+527222142692']],
            ],
        ],
        'Municipal – Nezahualcóyotl' => [
            [
                'nombre' => 'Comisaría General de Seguridad Ciudadana',
                'descripcion' => 'Línea municipal de emergencias y reportes de seguridad.',
                'icono' => 'escudo',
                'fuente' => $municipio,
                'telefonos' => [['numero' => '55 5743 4343', 'marcacion' => '+525557434343']],
            ],
            [
                'nombre' => 'Ayuntamiento de Nezahualcóyotl',
                'descripcion' => 'Conmutador para consultas y atención municipal.',
                'icono' => 'pin',
                'fuente' => $municipio,
                'telefonos' => [['numero' => '55 5716 9070', 'marcacion' => '+525557169070']],
            ],
            [
                'nombre' => 'ODAPAS',
                'descripcion' => 'Contacto de la Dirección General del organismo municipal de agua potable, alcantarillado y saneamiento.',
                'icono' => 'comercio',
                'fuente' => 'https://www.neza.gob.mx/organismos.php',
                'telefonos' => [['numero' => '55 2000 6600, ext. 1002', 'marcacion' => '+525520006600;ext=1002']],
            ],
        ],
    ],
];
