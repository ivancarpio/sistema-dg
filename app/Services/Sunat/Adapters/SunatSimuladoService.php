<?php

namespace App\Services\Sunat\Adapters;

use App\Models\Venta;
use App\Models\Configuracion;
use App\Models\ConfiguracionFiscal;
use App\Services\Sunat\Contracts\SunatServiceInterface;
use App\Services\Sunat\DTO\SunatResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class SunatSimuladoService implements SunatServiceInterface
{
    public function emitirComprobante(Venta $venta): SunatResponse
    {
        // 1. Validaciones previas
        if ($venta->tipo_documento === 'T') {
            return new SunatResponse(
                success: false,
                estado: 'NO_APLICA',
                codigo: 'ERR_NOTA_VENTA',
                mensaje: 'Las Notas de Venta internas (T001) son documentos de control interno y no se envían a SUNAT.'
            );
        }

        $config = ConfiguracionFiscal::datos();
        $rucEmisor = $config->ruc;
        $tipoDoc = $venta->tipo_documento ?: '03';
        $serie = $venta->serie ?: ($tipoDoc === '01' ? 'F001' : 'B001');
        $correlativo = str_pad($venta->correlativo ?: $venta->id, 8, '0', STR_PAD_LEFT);
        $numeroCompleto = "{$serie}-{$correlativo}";

        $fechaEmision = Carbon::parse($venta->fecha ?: now())->format('Y-m-d');
        $horaEmision = Carbon::parse($venta->fecha ?: now())->format('H:i:s');

        // Datos del cliente
        $cliente = $venta->clienteRelacionado;
        $tipoDocCli = $cliente?->tipo_documento_identidad ?: ($tipoDoc === '01' ? '6' : '1');
        $numDocCli = $cliente?->numero_documento ?: ($cliente?->ci_nit ?: ($tipoDoc === '01' ? '20000000001' : '00000000'));
        $razonSocialCli = $cliente?->razon_social ?: ($venta->cliente ?: 'CLIENTE VARIOS');

        // Totales e Impuestos dinámicos según configuración fiscal y moneda
        $total = floatval($venta->total);
        $porcIgv = floatval($config->porcentaje_igv ?? 18.00);
        $factorIgv = ($porcIgv > 0) ? (1 + ($porcIgv / 100)) : 1.0;
        $gravado = floatval($venta->subtotal_gravado > 0 ? $venta->subtotal_gravado : ($config->aplica_igv ? round($total / $factorIgv, 2) : 0.00));
        $igv = floatval($venta->igv > 0 ? $venta->igv : round($total - $gravado, 2));
        $exonerado = floatval($venta->subtotal_exonerado > 0 ? $venta->subtotal_exonerado : (!$config->aplica_igv ? $total : 0.00));
        $currencyCode = (Configuracion::paisOperacion() === 'PE') ? 'PEN' : 'BOB';

        // 2. Generación del XML UBL 2.1 estándar SUNAT
        $nombreBase = "{$rucEmisor}-{$tipoDoc}-{$numeroCompleto}";
        $xmlContent = $this->generarXmlUbl21(
            $config, $venta, $numeroCompleto, $tipoDoc, $fechaEmision, $horaEmision,
            $tipoDocCli, $numDocCli, $razonSocialCli, $gravado, $igv, $exonerado, $total,
            $currencyCode, $factorIgv, $config->aplica_igv
        );

        // 3. Cálculo del Hash / DigestValue SHA-256
        $hashRaw = base64_encode(hash('sha256', $xmlContent, true));

        // Insertar el Hash real en el XML simulado
        $xmlContent = str_replace('{{DIGEST_VALUE}}', $hashRaw, $xmlContent);

        // 4. Cadena estándar del Código QR SUNAT
        // Formato: RUC | TIPO_DOC | SERIE | CORRELATIVO | IGV | TOTAL | FECHA | TIPO_DOC_CLIENTE | NUM_DOC_CLIENTE | HASH |
        $qrData = implode('|', [
            $rucEmisor,
            $tipoDoc,
            $serie,
            $correlativo,
            number_format($igv, 2, '.', ''),
            number_format($total, 2, '.', ''),
            $fechaEmision,
            $tipoDocCli,
            $numDocCli,
            $hashRaw,
            ''
        ]);

        // 5. Almacenar XML en disco
        $xmlRelPath = "sunat/xml/{$nombreBase}.xml";
        Storage::disk('local')->put($xmlRelPath, $xmlContent);

        // 6. Generar CDR (Constancia de Recepción) simulada en ZIP
        $cdrRelPath = "sunat/cdr/R-{$nombreBase}.zip";
        $this->generarCdrZip(
            $nombreBase, $numeroCompleto, $rucEmisor, $tipoDoc, $fechaEmision, $horaEmision, $hashRaw, $cdrRelPath
        );

        $mensajeAprobacion = "La " . ($tipoDoc === '01' ? 'Factura' : 'Boleta') . " número {$numeroCompleto}, ha sido aceptada exitosamente.";

        // 7. Actualizar comprobante en la base de datos
        $venta->estado_sunat            = 'ACEPTADO';
        $venta->sunat_codigo_respuesta  = '0';
        $venta->sunat_mensaje_respuesta = $mensajeAprobacion;
        $venta->hash_cpe                = $hashRaw;
        $venta->qr_data                 = $qrData;
        $venta->xml_path                = $xmlRelPath;
        $venta->cdr_path                = $cdrRelPath;
        $venta->fecha_envio_sunat       = now();
        $venta->save();

        return new SunatResponse(
            success: true,
            estado: 'ACEPTADO',
            codigo: '0',
            mensaje: $mensajeAprobacion,
            hash: $hashRaw,
            qr_data: $qrData,
            xml_path: $xmlRelPath,
            cdr_path: $cdrRelPath
        );
    }

    public function consultarEstado(Venta $venta): SunatResponse
    {
        return new SunatResponse(
            success: true,
            estado: $venta->estado_sunat ?: 'PENDIENTE',
            codigo: $venta->sunat_codigo_respuesta ?: '0',
            mensaje: $venta->sunat_mensaje_respuesta ?: 'Consulta simulada exitosa',
            hash: $venta->hash_cpe,
            qr_data: $venta->qr_data,
            xml_path: $venta->xml_path,
            cdr_path: $venta->cdr_path
        );
    }

    /**
     * Construye un XML UBL 2.1 estándar de Invoice SUNAT
     */
    private function generarXmlUbl21(
        ConfiguracionFiscal $config, Venta $venta, string $numeroCompleto, string $tipoDoc,
        string $fecha, string $hora, string $tipoDocCli, string $numDocCli, string $razonCli,
        float $gravado, float $igv, float $exonerado, float $total,
        string $currencyCode = 'PEN', float $factorIgv = 1.18, bool $aplicaIgv = true
    ): string {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2" xmlns:ds="http://www.w3.org/2000/09/xmldsig#" xmlns:ext="urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2"/>');

        $exts = $xml->addChild('ext:UBLExtensions');
        $ext = $exts->addChild('ext:UBLExtension');
        $extContent = $ext->addChild('ext:ExtensionContent');
        $sig = $extContent->addChild('ds:Signature');
        $sigInfo = $sig->addChild('ds:SignedInfo');
        $sigInfo->addChild('ds:DigestValue', '{{DIGEST_VALUE}}');

        $xml->addChild('cbc:UBLVersionID', '2.1');
        $xml->addChild('cbc:CustomizationID', '2.0');
        $xml->addChild('cbc:ID', $numeroCompleto);
        $xml->addChild('cbc:IssueDate', $fecha);
        $xml->addChild('cbc:IssueTime', $hora);
        $xml->addChild('cbc:InvoiceTypeCode', $tipoDoc)->addAttribute('listID', '0101');
        $xml->addChild('cbc:DocumentCurrencyCode', $currencyCode);

        // Emisor
        $supplier = $xml->addChild('cac:AccountingSupplierParty');
        $partySup = $supplier->addChild('cac:Party');
        $partyIdSup = $partySup->addChild('cac:PartyIdentification');
        $partyIdSup->addChild('cbc:ID', $config->ruc)->addAttribute('schemeID', '6');
        $partyLegalSup = $partySup->addChild('cac:PartyLegalEntity');
        $partyLegalSup->addChild('cbc:RegistrationName', htmlspecialchars($config->razon_social));

        // Cliente
        $customer = $xml->addChild('cac:AccountingCustomerParty');
        $partyCust = $customer->addChild('cac:Party');
        $partyIdCust = $partyCust->addChild('cac:PartyIdentification');
        $partyIdCust->addChild('cbc:ID', $numDocCli)->addAttribute('schemeID', $tipoDocCli);
        $partyLegalCust = $partyCust->addChild('cac:PartyLegalEntity');
        $partyLegalCust->addChild('cbc:RegistrationName', htmlspecialchars($razonCli));

        // Totales de Impuesto (TaxTotal)
        $taxTotal = $xml->addChild('cac:TaxTotal');
        $taxTotal->addChild('cbc:TaxAmount', number_format($igv, 2, '.', ''))->addAttribute('currencyID', $currencyCode);
        $taxSub = $taxTotal->addChild('cac:TaxSubtotal');
        $taxSub->addChild('cbc:TaxableAmount', number_format($gravado > 0 ? $gravado : $exonerado, 2, '.', ''))->addAttribute('currencyID', $currencyCode);
        $taxSub->addChild('cbc:TaxAmount', number_format($igv, 2, '.', ''))->addAttribute('currencyID', $currencyCode);
        $taxCat = $taxSub->addChild('cac:TaxCategory');
        $taxScheme = $taxCat->addChild('cac:TaxScheme');
        $taxScheme->addChild('cbc:ID', $gravado > 0 ? '1000' : '9997');
        $taxScheme->addChild('cbc:Name', $gravado > 0 ? 'IGV' : 'EXO');
        $taxScheme->addChild('cbc:TaxTypeCode', 'VAT');

        // Total a Pagar (LegalMonetaryTotal)
        $legalTotal = $xml->addChild('cac:LegalMonetaryTotal');
        $legalTotal->addChild('cbc:LineExtensionAmount', number_format($gravado > 0 ? $gravado : $exonerado, 2, '.', ''))->addAttribute('currencyID', $currencyCode);
        $legalTotal->addChild('cbc:TaxInclusiveAmount', number_format($total, 2, '.', ''))->addAttribute('currencyID', $currencyCode);
        $legalTotal->addChild('cbc:PayableAmount', number_format($total, 2, '.', ''))->addAttribute('currencyID', $currencyCode);

        // Líneas de Ítems (valores unitarios y extensiones sin IGV cuando aplica IGV)
        $detalles = $venta->relationLoaded('detalles') ? $venta->detalles : $venta->detalles()->with('producto')->get();
        $numItem = 1;
        $divisorItem = ($aplicaIgv && $gravado > 0 && $factorIgv > 1) ? $factorIgv : 1.0;
        foreach ($detalles as $det) {
            $line = $xml->addChild('cac:InvoiceLine');
            $line->addChild('cbc:ID', (string) $numItem);
            $cantItem = floatval($det->cantidad);
            $line->addChild('cbc:InvoicedQuantity', number_format($cantItem, 2, '.', ''))->addAttribute('unitCode', 'NIU');
            $subtotBruto = floatval($det->subtotal ?: ($cantItem * floatval($det->precio_unitario)));
            $subtotBase  = round($subtotBruto / $divisorItem, 2);
            $valorUnit   = round(floatval($det->precio_unitario) / $divisorItem, 2);
            $line->addChild('cbc:LineExtensionAmount', number_format($subtotBase, 2, '.', ''))->addAttribute('currencyID', $currencyCode);

            $item = $line->addChild('cac:Item');
            $nombreProd = optional($det->producto)->nombre ?: 'Artículo Comercial';
            $item->addChild('cbc:Description', htmlspecialchars($nombreProd));

            $price = $line->addChild('cac:Price');
            $price->addChild('cbc:PriceAmount', number_format($valorUnit, 2, '.', ''))->addAttribute('currencyID', $currencyCode);

            $numItem++;
        }

        $dom = dom_import_simplexml($xml)->ownerDocument;
        $dom->formatOutput = true;
        return $dom->saveXML();
    }

    /**
     * Genera el ZIP oficial de la Constancia de Recepción (CDR)
     */
    private function generarCdrZip(
        string $nombreBase, string $numeroCompleto, string $ruc, string $tipoDoc,
        string $fecha, string $hora, string $hash, string $cdrRelPath
    ): void {
        $xmlCdr = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ar:ApplicationResponse xmlns:ar="urn:sunat:names:specification:ubl:peru:schema:xsd:ApplicationResponse-1" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2" xmlns:ds="http://www.w3.org/2000/09/xmldsig#">
    <cbc:UBLVersionID>2.0</cbc:UBLVersionID>
    <cbc:CustomizationID>1.0</cbc:CustomizationID>
    <cbc:ID>CDR-{$numeroCompleto}</cbc:ID>
    <cbc:IssueDate>{$fecha}</cbc:IssueDate>
    <cbc:IssueTime>{$hora}</cbc:IssueTime>
    <cac:Response>
        <cbc:ReferenceID>{$numeroCompleto}</cbc:ReferenceID>
        <cbc:ResponseCode>0</cbc:ResponseCode>
        <cbc:Description>La {$tipoDoc} número {$numeroCompleto}, ha sido aceptada.</cbc:Description>
    </cac:Response>
    <cac:DocumentResponse>
        <cac:Response>
            <cbc:ResponseCode>0</cbc:ResponseCode>
            <cbc:Description>Constancia de Recepción Homologada SUNAT (Modo Simulado / UBL 2.1)</cbc:Description>
        </cac:Response>
        <cac:DocumentReference>
            <cbc:ID>{$numeroCompleto}</cbc:ID>
            <cbc:DocumentTypeCode>{$tipoDoc}</cbc:DocumentTypeCode>
        </cac:DocumentReference>
    </cac:DocumentResponse>
</ar:ApplicationResponse>
XML;

        $tmpZipPath = tempnam(sys_get_temp_dir(), 'cdr_');
        $zip = new ZipArchive();
        if ($zip->open($tmpZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $zip->addFromString("R-{$nombreBase}.xml", $xmlCdr);
            $zip->close();

            Storage::disk('local')->put($cdrRelPath, file_get_contents($tmpZipPath));
            @unlink($tmpZipPath);
        }
    }
}
