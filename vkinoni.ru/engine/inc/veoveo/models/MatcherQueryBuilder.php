<?php

interface MatcherQueryBuilder
{
    public function build($apiData, $mapping);
}

abstract class BaseQueryBuilder implements MatcherQueryBuilder
{
    protected function prepareQuery($where)
    {
        global $db;

        $where = implode(' OR ', $where);
        return $db->query("SELECT id, date, xfields FROM " . USERPREFIX . "_post WHERE {$where}");
    }
}

class KinopoiskBaseQueryBuilder extends BaseQueryBuilder
{
    public function build($apiData, $mapping)
    {
        $kinopoiskIdField = $mapping['kinopoiskId'];

        $where = [];
        foreach ($apiData as $item) {
            if (!empty($item['kinopoiskId'])) {
                $where[] = "xfields LIKE '%{$kinopoiskIdField}|{$item['kinopoiskId']}%'";
            }
        }

        if (!$where) {
            return null;
        }

        return $this->prepareQuery($where);
    }
}

class KinopoiskVeoQueryBuilder extends BaseQueryBuilder
{
    public function build($apiData, $mapping)
    {
        $veoIdField = $mapping['id'];
        $kinopoiskIdField = $mapping['kinopoiskId'];

        $where = [];
        foreach ($apiData as $item) {
            if (!empty($item['kinopoiskId'])) {
                $where[] = "xfields LIKE '%{$kinopoiskIdField}|{$item['kinopoiskId']}%'";
            }

            $where[] = "xfields LIKE '%{$veoIdField}|{$item['id']}%'";
        }

        if (!$where) {
            return null;
        }

        return $this->prepareQuery($where);
    }
}

class ImdbBaseQueryBuilder extends BaseQueryBuilder
{
    public function build($apiData, $mapping)
    {
        $imdbIdField = $mapping['imdbId'];

        $where = [];
        foreach ($apiData as $item) {
            if (!empty($item['imdbId'])) {
                $imdbIdCleared = getClearedImdbId($item['imdbId']);

                $where[] = "xfields LIKE '%{$imdbIdField}|{$imdbIdCleared}%'";
                $where[] = "xfields LIKE '%{$imdbIdField}|tt{$imdbIdCleared}%'";
            }
        }

        if (!$where) {
            return null;
        }

        return $this->prepareQuery($where);
    }
}

class ImdbVeoQueryBuilder extends BaseQueryBuilder
{
    public function build($apiData, $mapping)
    {
        $veoIdField = $mapping['id'];
        $imdbIdField = $mapping['imdbId'];

        $where = [];
        foreach ($apiData as $item) {
            if (!empty($item['imdbId'])) {
                $imdbIdCleared = getClearedImdbId($item['imdbId']);

                $where[] = "xfields LIKE '%{$imdbIdField}|{$imdbIdCleared}%'";
                $where[] = "xfields LIKE '%{$imdbIdField}|tt{$imdbIdCleared}%'";
            }

            $where[] = "xfields LIKE '%{$veoIdField}|{$item['id']}%'";
        }

        if (!$where) {
            return null;
        }

        return $this->prepareQuery($where);
    }
}

class KinopoiskImdbQueryBuilder extends BaseQueryBuilder
{
    public function build($apiData, $mapping)
    {
        $kinopoiskIdField = $mapping['kinopoiskId'];
        $imdbIdField = $mapping['imdbId'];

        $where = [];
        foreach ($apiData as $item) {
            if (!empty($item['kinopoiskId'])) {
                $where[] = "xfields LIKE '%{$kinopoiskIdField}|{$item['kinopoiskId']}%'";
            }
            if (!empty($item['imdbId'])) {
                $imdbIdCleared = getClearedImdbId($item['imdbId']);

                $where[] = "xfields LIKE '%{$imdbIdField}|{$imdbIdCleared}%'";
                $where[] = "xfields LIKE '%{$imdbIdField}|tt{$imdbIdCleared}%'";
            }
        }

        if (!$where) {
            return null;
        }

        return $this->prepareQuery($where);
    }
}

class KinopoiskImdbVeoQueryBuilder extends BaseQueryBuilder
{
    public function build($apiData, $mapping)
    {
        $veoIdField = $mapping['id'];
        $kinopoiskIdField = $mapping['kinopoiskId'];
        $imdbIdField = $mapping['imdbId'];

        $where = [];
        foreach ($apiData as $item) {
            if (!empty($item['kinopoiskId'])) {
                $where[] = "xfields LIKE '%{$kinopoiskIdField}|{$item['kinopoiskId']}%'";
            }
            if (!empty($item['imdbId'])) {
                $imdbIdCleared = getClearedImdbId($item['imdbId']);

                $where[] = "xfields LIKE '%{$imdbIdField}|{$imdbIdCleared}%'";
                $where[] = "xfields LIKE '%{$imdbIdField}|tt{$imdbIdCleared}%'";
            }

            $where[] = "xfields LIKE '%{$veoIdField}|{$item['id']}%'";
        }

        if (!$where) {
            return null;
        }

        return $this->prepareQuery($where);
    }
}