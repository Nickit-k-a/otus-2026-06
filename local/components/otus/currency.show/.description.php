<?
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

$arComponentDescription = array(
    "NAME" => GetMessage("CURRENCY_SHOW_NAME"),
    "DESCRIPTION" => GetMessage("CURRENCY_SHOW_DESCRIPTION"),
    "ICON" => "/images/news_list.gif",
    "SORT" => 20,
    "CACHE_PATH" => "Y",
    "PATH" => array(
        "ID" => "otus",
        "CHILD" => array(
            "ID" => "currency",
            "NAME" => GetMessage("CURRENCY_SHOW_NAME"),
            "SORT" => 10,
            "CHILD" => array(
                "ID" => "views",
            ),
        ),
    ),
);