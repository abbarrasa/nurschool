<?php

namespace Nurschool\Application\Identity\Contract;

interface CurrentIdentity
{
    public function email(): ?string;
}
