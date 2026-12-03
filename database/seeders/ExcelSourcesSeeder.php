<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExcelSourcesSeeder extends Seeder
{
    public function run(): void
    {
        $registros = [
            // TABLERO: VENTAS DE VEHÍCULOS LIGEROS
            [
                'codigo' => 'EXPORTACION',
        
                'nombre' => 'Exportación de vehículos',
                'descripcion' => 'Archivo de exportación utilizado en la página Producción y Expo.',
            ],
            [
                'codigo' => 'PRODUCCION',
                'nombre' => 'Producción de vehículos',
                'descripcion' => 'Archivo de producción utilizado en la página Producción y Expo.',
            ],
            [
                'codigo' => 'VENTASLIGEROS',
                'nombre' => 'Ventas de vehículos ligeros',
                'descripcion' => 'Archivo comercial utilizado en las páginas de ventas y análisis comercial.',
            ],

            // TABLERO: VEHÍCULOS HÍBRIDOS Y ELÉCTRICOS
            [
                'codigo' => 'ECOLOGICOS',
                'nombre' => 'Vehículos ecológicos',
                'descripcion' => 'Archivo utilizado en las páginas Ventas, Histórico y Regiones.',
            ],
            [
                'codigo' => 'MARCASMODELOS',
                'nombre' => 'Marcas y modelos',
                'descripcion' => 'Archivo utilizado en la página Modelos.',
            ],
            [
                'codigo' => 'VENTASVEHICULOS',
                'nombre' => 'Ventas de vehículos',
                'descripcion' => 'Archivo complementario utilizado en la página Ventas.',
            ],

            // TABLERO: VEHÍCULOS LIGEROS Y COMPARATIVOS
            [
                'codigo' => 'COMPARATIVOS',
                'nombre' => 'Comparativos',
                'descripcion' => 'Especificaciones técnicas y características de modelos y marcas competidoras.',
            ],
            [
                'codigo' => 'IMAGENESMODELOS',
                'nombre' => 'Imágenes de modelos',
                'descripcion' => 'Fotografías de vehículos y logotipos de marcas y modelos.',
            ],
            [
                'codigo' => 'PRECIOSOFERTAS',
                'nombre' => 'Precios y ofertas',
                'descripcion' => 'Precios de lista, descuentos y condiciones comerciales.',
            ],
            [
                'codigo' => 'SEGMENTOFOTON',
                'nombre' => 'Segmento FOTON',
                'descripcion' => 'Archivo utilizado en la gráfica Ventas por Mercado de la página FOTON.',
            ],
            [
                'codigo' => 'VENTAS_LIGEROS',
                'nombre' => 'Ventas ligeros',
                'descripcion' => 'Archivo utilizado en las páginas FOTON, Clases y No INEGI.',
            ],
            [
                'codigo' => 'VENTASVEHICULOSECOLOGICOS',
                'nombre' => 'Ventas de vehículos ecológicos',
                'descripcion' => 'Archivo utilizado en la página Ecológicos.',
            ],

            // EMPLACAMIENTOS
            [
                'codigo' => 'EMPLACAMIENTOS',
                'nombre' => 'Emplacamientos',
                'descripcion' => 'Archivo de emplacamientos por empresa, estado, marca, clase y estructura.',
            ],

            // BASE DE IDENTIFICACIÓN DE CLUSTERS
            [
                'codigo' => 'BASEIDENTIFICACIONCLUSTERS',
                'nombre' => 'Base de identificación de clusters',
                'descripcion' => 'Directorio de distribuidores y puntos de venta por fabricante, ubicación y segmento.',
            ],

            // VENTAS (RETAIL, WS), PRODUCCIÓN E INVENTARIO
            [
                'codigo' => 'INVENTARIOS',
                'nombre' => 'Inventarios',
                'descripcion' => 'Inventario de unidades por distribuidor, VIN, modelo, estatus y periodo.',
            ],
            [
                'codigo' => 'PRODUCCION_PDN',
                'nombre' => 'Producción (PDN)',
                'descripcion' => 'Registro de producción de unidades por VIN, origen, fechas de recepción/producción y segmento.',
            ],
            [
                'codigo' => 'RETAIL',
                'nombre' => 'Retail',
                'descripcion' => 'Ventas retail a cliente final por distribuidor, VIN, facturación y modelo.',
            ],
            [
                'codigo' => 'WHOLESALE',
                'nombre' => 'Wholesale (WS)',
                'descripcion' => 'Ventas mayoreo (wholesale) por cliente, VIN relacionado, segmento y ubicación.',
            ],

            // INVENTARIOS DE LA INDUSTRIA
            [
                'codigo' => 'BASE_INVENTARIOS_INDUSTRIA',
                'nombre' => 'Inventarios de la industria (BASE)',
                'descripcion' => 'Base multi-hoja (PN, IMP, EXPO, VNTA) de producción, importación, exportación y ventas de la industria.',
            ],

            // VEHÍCULOS PESADOS
            [
                'codigo' => 'COMPARATIVOS_PESADOS',
                'nombre' => 'Comparativos pesados',
                'descripcion' => 'Especificaciones técnicas, precios y capacidades de vehículos pesados y competidores.',
            ],
            [
                'codigo' => 'IMAGENES_PESADOS',
                'nombre' => 'Imágenes de pesados',
                'descripcion' => 'Fotografías de unidades y logotipos de marcas de vehículos pesados.',
            ],
            [
                'codigo' => 'PROMOCIONES_PESADOS',
                'nombre' => 'Promociones pesados',
                'descripcion' => 'Precios, bonos, meses sin intereses, comisión por apertura y tasas de interés de vehículos pesados.',
            ],
            [
                'codigo' => 'VENTAS_ANPACT',
                'nombre' => 'Ventas ANPACT',
                'descripcion' => 'Histórico de ventas mayoreo y menudeo ANPACT por fecha, segmento y clase.',
            ],
            [
                'codigo' => 'VENTAS_MODELOS_FOTON',
                'nombre' => 'Ventas de modelos de FOTON',
                'descripcion' => 'Ventas por modelo de FOTON, tipo de venta (mayoreo/menudeo), clase y segmento.',
            ],
            [
                'codigo' => 'VENTAS_PESADOS_ENERGIA',
                'nombre' => 'Ventas de vehículos pesados por energía',
                'descripcion' => 'Ventas al menudeo y mayoreo de vehículos pesados desglosadas por fuente de energía.',
            ],
            [
                'codigo' => 'VENTAS_VEHICULOS_PESADOS',
                'nombre' => 'Ventas de vehículos pesados',
                'descripcion' => 'Ventas al menudeo y mayoreo de vehículos pesados por marca, segmento y clase.',
            ],

            // ARCHIVO DE AVANCES
            [
                'codigo' => 'AVANCES_BASE_LIGEROS',
                'nombre' => 'Avances - Base ligeros',
                'descripcion' => 'Base de avances de vehículos ligeros por marca/modelo (BASE_LIGEROS) y acumulado mensual (AÑOS).',
            ],
        ];

        DB::transaction(function () use ($registros) {
            foreach ($registros as $registro) {
                DB::table('excel_sources')->updateOrInsert(
                    [
                        'codigo' => $registro['codigo'],
                    ],
                    [
                        'nombre'      => $registro['nombre'],
                        'descripcion' => $registro['descripcion'],
                        'estado'      => 2,
                        'updated_at'  => now(),
                    ]
                );
            }
        });
    }
}
