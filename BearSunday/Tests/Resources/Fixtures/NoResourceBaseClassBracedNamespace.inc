<?php

namespace Fixtures\Resource\Page {
    use BEAR\Resource\ResourceObject;
    use BEAR\Sunday\Inject\ResourceInject;

    // OK: a trait of a framework in a braced namespace
    class BracedResource extends ResourceObject
    {
        use ResourceInject;
    }

    class BracedTraitResource extends ResourceObject
    {
        // ERROR: resolves against the braced namespace
        use PageTrait;
    }
}
