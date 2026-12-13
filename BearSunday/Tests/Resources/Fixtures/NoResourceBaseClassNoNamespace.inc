<?php

use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Inject\ResourceInject;

// OK: without an application namespace, no trait is reported
class GlobalResource extends ResourceObject
{
    use ResourceInject;
    use \BEAR\Streamer\StreamTransferInject;
}
