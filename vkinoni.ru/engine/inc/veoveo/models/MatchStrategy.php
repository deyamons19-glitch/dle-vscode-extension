<?php

abstract class AbstractMatchStrategy
{
    private $queryBuilder;

    public function __construct($queryBuilder)
    {
        $this->queryBuilder = $queryBuilder;
    }

    public abstract function match($localData, $apiData, $mapping);

    public abstract function validate($apidata);

    public function prepareWhereQuery($apiData, $mapping)
    {
        return $this->queryBuilder->build($apiData, $mapping);
    }
}

class KinopoiskBaseStrategy extends AbstractMatchStrategy
{
    public function match($localData, $apiData, $mapping)
    {
        $kinopoiskIdField = $mapping['kinopoiskId'];

        return !empty($apiData['kinopoiskId']) && !empty($localData[$kinopoiskIdField]) &&
            $apiData['kinopoiskId'] == $localData[$kinopoiskIdField];
    }

    public function validate($apidata)
    {
        return !empty($apidata['kinopoiskId']) &&
            $apidata['kinopoiskId'] != '0' &&
            $apidata['kinopoiskId'] !== 0;
    }
}

class KinopoiskVeoStrategy extends AbstractMatchStrategy
{
    public function match($localData, $apiData, $mapping)
    {
        $veoIdField = $mapping['id'];
        $kinopoiskIdField = $mapping['kinopoiskId'];

        $matchByKpId = !empty($apiData['kinopoiskId']) && !empty($localData[$kinopoiskIdField]) &&
            $apiData['kinopoiskId'] == $localData[$kinopoiskIdField];
        $matchByVeoId = !empty($localData[$veoIdField]) && $apiData['id'] == $localData[$veoIdField];

        return $matchByKpId || $matchByVeoId;
    }

    public function validate($apidata)
    {
        return true;
    }
}

class ImdbBaseStrategy extends AbstractMatchStrategy
{
    public function match($localData, $apiData, $mapping)
    {
        $imdbIdField = $mapping['imdbId'];

        return !empty($apiData['imdbId']) && !empty($localData[$imdbIdField]) &&
            veoCheckImdbIdEquals($apiData['imdbId'], $localData[$imdbIdField]);
    }

    public function validate($apidata)
    {
        return !empty($apidata['imdbId']) &&
            $apidata['imdbId'] != '0' &&
            $apidata['imdbId'] !== 0;
    }
}

class ImdbVeoStrategy extends AbstractMatchStrategy
{
    public function match($localData, $apiData, $mapping)
    {
        $veoIdField = $mapping['id'];
        $imdbIdField = $mapping['imdbId'];

        $matchByImdbId = !empty($apiData['imdbId']) && !empty($localData[$imdbIdField]) &&
            veoCheckImdbIdEquals($apiData['imdbId'], $localData[$imdbIdField]);
        $matchByVeoId = !empty($localData[$veoIdField]) && $apiData['id'] == $localData[$veoIdField];

        return $matchByImdbId || $matchByVeoId;
    }

    public function validate($apidata)
    {
        return true;
    }
}

class KinopoiskImdbStrategy extends AbstractMatchStrategy
{
    public function match($localData, $apiData, $mapping)
    {
        $kinopoiskIdField = $mapping['kinopoiskId'];
        $imdbIdField = $mapping['imdbId'];

        $matchByKpId = !empty($apiData['kinopoiskId']) && !empty($localData[$kinopoiskIdField]) &&
            $apiData['kinopoiskId'] == $localData[$kinopoiskIdField];
        $matchByImdbId = !empty($apiData['imdbId']) && !empty($localData[$imdbIdField]) &&
            veoCheckImdbIdEquals($apiData['imdbId'], $localData[$imdbIdField]);

        return $matchByImdbId || $matchByKpId;
    }

    public function validate($apidata)
    {
        $validBykpId = !empty($apidata['kinopoiskId']) &&
            $apidata['kinopoiskId'] != '0' &&
            $apidata['kinopoiskId'] !== 0;
        $validByImdbId = !empty($apidata['imdbId']) &&
            $apidata['imdbId'] != '0' &&
            $apidata['imdbId'] !== 0;

        return $validBykpId || $validByImdbId;
    }
}

class KinopoiskImdbVeoStrategy extends AbstractMatchStrategy
{
    public function match($localData, $apiData, $mapping)
    {
        $veoIdField = $mapping['id'];
        $kinopoiskIdField = $mapping['kinopoiskId'];
        $imdbIdField = $mapping['imdbId'];

        $matchByKpId = !empty($apiData['kinopoiskId']) && !empty($localData[$kinopoiskIdField]) &&
            $apiData['kinopoiskId'] == $localData[$kinopoiskIdField];
        $matchByImdbId = !empty($apiData['imdbId']) && !empty($localData[$imdbIdField]) &&
            veoCheckImdbIdEquals($apiData['imdbId'], $localData[$imdbIdField]);
        $matchByVeoId = !empty($localData[$veoIdField]) && $apiData['id'] == $localData[$veoIdField];

        return $matchByImdbId || $matchByKpId || $matchByVeoId;
    }

    public function validate($apidata)
    {
        return true;
    }
}