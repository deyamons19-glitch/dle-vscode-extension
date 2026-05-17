<?php

namespace CCDN\Helpers\Api\Response;

interface GenreInterface extends ResponseInterface
{

    /**
     * @return int|null
     */
    public function getId();

    /**
     * @return string|null
     */
    public function getName();

}
