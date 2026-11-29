<?

use Bitrix\Main\Page\Asset;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
$APPLICATION->SetTitle(""); ?><?php
$APPLICATION->SetTitle("ДЗ #5: Компонент списка таблицы БД");

Asset::getInstance()->addCss('//cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css');

?>
<h1 class="mb-3"><? $APPLICATION->ShowTitle() ?></h1>
<h4 class="mb-3">Пояснительная записка</h4>
<div>
	 Реализован компонент <code>otus:currency.show</code>, который выводит курс выбранной валюты (код, значение, дату и время обновления с учётом региональной таймзоны) из собственной ORM-таблицы <code>app_currency</code> (модель <code>Local\App\Tables\CurrencyTable</code>)(на основе&nbsp;<a href="http://project.localhost/bitrix/admin/perfmon_table.php?lang=ru&table_name=b_catalog_currency">b_catalog_currency</a>). Список доступных для выбора валют в параметрах компонента (<code>.parameters.php</code>) формируется методом <code>getCurrencyList()</code> из модуля "Курсы валют" Битрикса, а метод <code>getList()</code> возвращает данные конкретной валюты из собственной таблицы. Шаблон компонента выводит результат в виде узкой плашки на всю ширину страницы.
</div>
 <br>
 <br>
<hr>
<div class="card shadow-sm mt-4">
	<div class="card-header bg-success text-white">
		 Файлы проекта
	</div>
	<ul class="list-group list-group-flush">
		<li class="list-group-item list-group-item-action"> <a href="/homeworks/homework5/test.php" class="d-flex justify-content-between align-items-center">
		Ссылка на тестовую страницу с компонентом <span class="badge bg-warning">
		Ссылка на просмотр </span> </a> </li>
		<li class="list-group-item list-group-item-action"> <a href="/bitrix/admin/fileman_admin.php?lang=ru&path=%2Flocal%2Fcomponents%2Fotus%2Fcurrency.show&site=s1" class="d-flex justify-content-between align-items-center">
		Папка компонента otus:currency.show <span class="badge bg-success">
		Ссылка на просмотр в админке </span> </a> </li>
		<li class="list-group-item list-group-item-action"> <a href="/bitrix/admin/fileman_file_view.php?path=%2Flocal%2Fcomponents%2Fotus%2Fcurrency.show%2Fclass.php&site=s1&lang=ru" class="d-flex justify-content-between align-items-center">
		Основной файл компонента (class.php) <span class="badge bg-warning">
		файл в админке </span> </a> </li>
		<li class="list-group-item list-group-item-action"> <a href="/bitrix/admin/fileman_file_view.php?path=%2Flocal%2Fcomponents%2Fotus%2Fcurrency.show%2F.description.php&site=s1&lang=ru" class="d-flex justify-content-between align-items-center">
		.description.php <span class="badge bg-warning">
		файл в админке </span> </a> </li>
		<li class="list-group-item list-group-item-action"> <a href="/bitrix/admin/fileman_file_view.php?path=%2Flocal%2Fcomponents%2Fotus%2Fcurrency.show%2F.parameters.php&site=s1&lang=ru" class="d-flex justify-content-between align-items-center">
		.parameters.php <span class="badge bg-warning">
		файл в админке </span> </a> </li>
		<li class="list-group-item list-group-item-action"> <a href="/bitrix/admin/fileman_file_view.php?path=%2Flocal%2Fcomponents%2Fotus%2Fcurrency.show%2Ftemplates%2F.default%2Ftemplate.php&site=s1&lang=ru" class="d-flex justify-content-between align-items-center">
		template.php <span class="badge bg-warning">
		файл в админке </span> </a> </li>
		<li class="list-group-item list-group-item-action"> <a href="/bitrix/admin/fileman_file_edit.php?path=%2Flocal%2FApp%2FTables%2FCurrencyTable.php&full_src=Y&site=s1&lang=ru&&filter=Y&set_filter=Y" class="d-flex justify-content-between align-items-center">
		ORM-модель CurrencyTable.php <span class="badge bg-warning">
		файл в админке </span> </a> </li>
	</ul>
</div>
<br><? require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php"); ?>