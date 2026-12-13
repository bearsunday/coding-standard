<?php

namespace Fixtures\Support;

use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Inject\ResourceInject as SomeTrait;

class Helper
{
}

namespace Fixtures\Resource\Page;

// ERROR: the imports of the namespace above do not apply here
class SecondNamespaceResource extends ResourceObject
{
    // ERROR
    use SomeTrait;
}
