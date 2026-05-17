<?php

interface IContentHandler
{
    public function __construct($settings, $contentManager, $matcherStrategy, $logFile);
    public function setReport($report);
    public function handle($res, $taskType);

    public function handleLocal($apiData, $news, $taskType);

    public function handleRewrite($lastId, $pageSize);
}