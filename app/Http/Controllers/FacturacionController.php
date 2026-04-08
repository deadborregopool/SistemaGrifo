<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Company;
use Greenter\Model\Company\Address;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;

class FacturacionController extends Controller
{
    public function emitir()
    {
        // 1. Configuración
        $see = new See();
        $ruta_cert = storage_path('app/public/certificados/certificate.pem');
        
        if (!file_exists($ruta_cert)) {
            return response()->json(['error' => 'No encuentro el certificado en: ' . $ruta_cert]);
        }

        $see->setCertificate(file_get_contents($ruta_cert));
        $see->setService(SunatEndpoints::FE_BETA);
        $see->setClaveSOL('20123456789', 'MODDATOS', 'MODDATOS');

        // 2. Datos (Cliente y Emisor)
        $client = (new Client())
            ->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRznSocial('CLIENTE DE PRUEBA');

        $company = (new Company())
            ->setRuc('20123456789')
            ->setRazonSocial('MI EMPRESA S.A.C.')
            ->setAddress((new Address())
                ->setUbigueo('150101')
                ->setDepartamento('LIMA')
                ->setProvincia('LIMA')
                ->setDistrito('LIMA')
                ->setUrbanizacion('-')
                ->setDireccion('Av. Prueba 123')
                ->setCodLocal('0000'));

        // 3. Factura
        $invoice = (new Invoice())
            ->setUblVersion('2.1')
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo(rand(1, 9999))
            ->setFechaEmision(new \DateTime())
            ->setFormaPago(new FormaPagoContado())
            ->setTipoMoneda('PEN')
            ->setCompany($company)
            ->setClient($client)
            ->setMtoOperGravadas(100.00)
            ->setMtoIGV(18.00)
            ->setTotalImpuestos(18.00)
            ->setValorVenta(100.00)
            ->setSubTotal(118.00)
            ->setMtoImpVenta(118.00);

        $detail = (new SaleDetail())
            ->setCodProducto('P001')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setMtoValorUnitario(50.00)
            ->setDescripcion('PRODUCTO TEST')
            ->setMtoBaseIgv(100)
            ->setPorcentajeIgv(18.00)
            ->setIgv(18.00)
            ->setTipAfeIgv('10')
            ->setTotalImpuestos(18.00)
            ->setMtoValorVenta(100.00)
            ->setMtoPrecioUnitario(59.00);

        $invoice->setDetails([$detail])
            ->setLegends([(new Legend())->setCode('1000')->setValue('SON CIENTO DIECIOCHO SOLES')]);

        // 4. Envío
        try {
            $result = $see->send($invoice);
            
            if (!$result->isSuccess()) {
                return response()->json([
                    'status' => 'ERROR SUNAT',
                    'mensaje' => $result->getError()->getMessage()
                ]);
            }

            return response()->json([
                'status' => 'EXITO',
                'mensaje' => 'Factura aceptada por SUNAT',
                'cdr' => 'XML generado correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'ERROR CRITICO',
                'mensaje' => $e->getMessage() // Aquí saldría si falta SOAP
            ]);
        }
    }
}