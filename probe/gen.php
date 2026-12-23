<?php
// php probe/gen.php <outdir>
require __DIR__ . '/../vendor/autoload.php';
use Sprain\SwissQrBill as Q;
use Sprain\SwissQrBill\DataGroup\Element as El;
use Sprain\SwissQrBill\PaymentPart\Output\DisplayOptions;
error_reporting(E_ALL & ~E_USER_DEPRECATED & ~E_DEPRECATED);
$out = $argv[1]; @mkdir($out, 0777, true);
function bill(array $o = []): Q\QrBill {
    $b = Q\QrBill::create();
    $b->setCreditor(El\StructuredAddress::createWithStreet($o['cred'] ?? 'Muster AG', $o['street'] ?? 'Bahnhofstrasse', '1', '8000', $o['city'] ?? 'Zürich', 'CH'));
    $b->setCreditorInformation(El\CreditorInformation::create('CH9300762011623852957'));
    $b->setPaymentAmountInformation(El\PaymentAmountInformation::create('CHF', array_key_exists('amount', $o) ? $o['amount'] : 1234.5));
    $b->setPaymentReference(El\PaymentReference::create(El\PaymentReference::TYPE_NON));
    if ($o['debtor'] ?? 'Erika Beispiel') $b->setUltimateDebtor(El\StructuredAddress::createWithStreet($o['debtor'] ?? 'Erika Beispiel', 'Weg', '2', '3000', 'Bern', 'CH'));
    if (isset($o['msg']) || isset($o['info'])) $b->setAdditionalInformation(El\AdditionalInformation::create($o['msg'] ?? null, $o['info'] ?? null));
    foreach ($o['alt'] ?? [] as $a) $b->addAlternativeScheme(El\AlternativeScheme::create($a));
    return $b;
}
$cases = [
  'kontext' => ['cred' => 'Kontext.ch AG'],
  'vertragstext' => ['msg' => 'Siehe Vertragstext.'],
  'onlytext' => ['msg' => 'text.', 'cred' => 'text.', 'debtor' => 'text.'],
  'key' => ['msg' => 'text.reference', 'debtor' => 'text.creditor'],
  'multiline' => ['msg' => "Zeile eins Kontext.\nZeile zwei text.\ndrei", 'info' => '//S1/10/Subtext.1'],
  'umlaut' => ['cred' => 'Größe & Söhne Übertext.ch', 'street' => 'Rütiäöüéèçstrasse', 'msg' => 'Zürich Häuser-Kontext. für ö'],
  'alt' => ['alt' => ['Name AV1: UV;UltraPay005;text.12345', 'XY;Kontext.2']],
  'placeholders' => ['amount' => null, 'debtor' => ''],
  'placeholders_text' => ['amount' => null, 'debtor' => '', 'cred' => 'Kontext.ch AG', 'msg' => 'Siehe Vertragstext.'],
  'plain' => ['msg' => 'Rechnung 42'],
];
$bills = [];
foreach ($cases as $n => $o) foreach (['de','fr','it','en','rm'] as $l) $bills["c-$n-$l"] = [bill($o), $l];
$prov = new class('x') extends PHPUnit\Framework\TestCase { use Sprain\Tests\SwissQrBill\TraitValidQrBillsProvider; };
foreach ($prov::validQrBillsProvider() as $row) { $row = array_values($row); foreach (['de','en'] as $l) $bills["r-{$row[0]}-$l"] = [$row[1], $l]; }
foreach ($bills as $n => [$b, $l]) {
    if (count($b->getViolations())) { echo "INVALID $n: "; foreach ($b->getViolations() as $v) echo $v->getPropertyPath(), ' ', $v->getMessage(), '; '; echo "\n"; continue; }
    $d = (new DisplayOptions())->setPrintable(false);
    $f = new Fpdf\Fpdf('P', 'mm', 'A4'); $f->AddPage();
    (new Q\PaymentPart\Output\FpdfOutput\FpdfOutput($b, $l, $f))->setDisplayOptions($d)->getPaymentPart();
    $f->Output("$out/fpdf-$n.pdf", 'F');
    $t = new TCPDF('P', 'mm', 'A4', true, 'ISO-8859-1'); $t->setPrintHeader(false); $t->setPrintFooter(false); $t->AddPage();
    (new Q\PaymentPart\Output\TcPdfOutput\TcPdfOutput($b, $l, $t))->setDisplayOptions($d)->setQrCodeImageFormat('png')->getPaymentPart();
    file_put_contents("$out/tcpdf-$n.pdf", $t->Output('', 'S'));
    file_put_contents("$out/html-$n.html", (new Q\PaymentPart\Output\HtmlOutput\HtmlOutput($b, $l))->setDisplayOptions($d)->getPaymentPart());
}
echo count($bills), " bills\n";
