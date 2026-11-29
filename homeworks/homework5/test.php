<?
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
$APPLICATION->SetTitle("Страница вывода компонента валют");
?><?$APPLICATION->IncludeComponent(
	"otus:currency.show", 
	".default", 
	[
		"COMPONENT_TEMPLATE" => ".default",
		"CURRENCY" => "EUR"
	],
	false
);?><?
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php");
?>