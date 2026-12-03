<?php

use App\Imports\Handlers\ExportacionImporter;
use App\Imports\Handlers\ProduccionImporter;
use App\Imports\Handlers\VentasLigerosImporter;

use App\Imports\Handlers\EcologicosImporter;
use App\Imports\Handlers\MarcasModelosImporter;
use App\Imports\Handlers\VentasVehiculosImporter;

use App\Imports\Handlers\ComparativosImporter;
use App\Imports\Handlers\ImagenesModelosImporter;
use App\Imports\Handlers\PreciosOfertasImporter;

use App\Imports\Handlers\SegmentoFotonImporter;
use App\Imports\Handlers\Ventas_LigerosImporter;
use App\Imports\Handlers\VentasVehiculosEcologicosImporter;

use App\Imports\Handlers\EmplacamientosImporter;
use App\Imports\Handlers\BaseIdentificacionClustersImporter;
use App\Imports\Handlers\InventariosImporter;
use App\Imports\Handlers\ProduccionPdnImporter;
use App\Imports\Handlers\RetailImporter;
use App\Imports\Handlers\WholesaleImporter;

use App\Imports\Handlers\BaseInventariosIndustriaImporter;
use App\Imports\Handlers\ComparativosPesadosImporter;
use App\Imports\Handlers\ImagenesPesadosImporter;
use App\Imports\Handlers\PromocionesPesadosImporter;
use App\Imports\Handlers\VentasAnpactImporter;
use App\Imports\Handlers\VentasModelosFotonImporter;
use App\Imports\Handlers\VentasVehiculosPesadosEnergiaImporter;
use App\Imports\Handlers\VentasVehiculosPesadosImporter;
use App\Imports\Handlers\AvancesBaseLigerosImporter;



return [
    'EXPORTACION'                   => ExportacionImporter::class,
    'PRODUCCION'                    => ProduccionImporter::class,
    'VENTASLIGEROS'                 => VentasLigerosImporter::class,

    'ECOLOGICOS'                    => EcologicosImporter::class,
    'MARCASMODELOS'                 => MarcasModelosImporter::class,
    'VENTASVEHICULOS'               => VentasVehiculosImporter::class,

    'COMPARATIVOS'                  => ComparativosImporter::class,
    'IMAGENESMODELOS'               => ImagenesModelosImporter::class,
    'PRECIOSOFERTAS'                => PreciosOfertasImporter::class,

    'SEGMENTOFOTON'                 => SegmentoFotonImporter::class,
    'VENTAS_LIGEROS'                => Ventas_LigerosImporter::class,
    'VENTASVEHICULOSECOLOGICOS'     => VentasVehiculosEcologicosImporter::class,

    'EMPLACAMIENTOS'                => EmplacamientosImporter::class,
    'BASEIDENTIFICACIONCLUSTERS'    => BaseIdentificacionClustersImporter::class,

    'INVENTARIOS'                   => InventariosImporter::class,
    'PRODUCCION_PDN'                => ProduccionPdnImporter::class,
    'RETAIL'                        => RetailImporter::class,
    'WHOLESALE'                     => WholesaleImporter::class,

    'BASE_INVENTARIOS_INDUSTRIA'    => BaseInventariosIndustriaImporter::class,

    'COMPARATIVOS_PESADOS'          => ComparativosPesadosImporter::class,
    'IMAGENES_PESADOS'              => ImagenesPesadosImporter::class,
    'PROMOCIONES_PESADOS'           => PromocionesPesadosImporter::class,
    'VENTAS_ANPACT'                 => VentasAnpactImporter::class,
    'VENTAS_MODELOS_FOTON'          => VentasModelosFotonImporter::class,
    'VENTAS_PESADOS_ENERGIA'        => VentasVehiculosPesadosEnergiaImporter::class,
    'VENTAS_VEHICULOS_PESADOS'      => VentasVehiculosPesadosImporter::class,

    'AVANCES_BASE_LIGEROS'          => AvancesBaseLigerosImporter::class,


];
