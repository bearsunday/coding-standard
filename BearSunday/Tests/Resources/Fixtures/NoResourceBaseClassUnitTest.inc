<?php

namespace Fixtures\Resource;

use App\Support\AbstractPage;
use BEAR\Resource\ResourceObject;
use BEAR\Resource\ResourceObject as Base;
use BEAR\Sunday\Inject\ResourceInject;
use Some\{Other, Thing as Alias};

// OK: extends ResourceObject via import
class ImportedResource extends ResourceObject
{
}

// OK: extends ResourceObject via alias
class AliasedResource extends Base
{
}

// OK: extends ResourceObject via fully qualified name
class QualifiedResource extends \BEAR\Resource\ResourceObject
{
}

// OK: no parent
class PlainResource
{
}

// ERROR: custom base class
class CustomBaseResource extends AbstractPage
{
}

// ERROR: same-namespace class, not imported
class SameNamespaceResource extends AbstractResource
{
}

// ERROR: a ResourceObject of another vendor
class ForeignResource extends \Other\ResourceObject
{
}

// ERROR: grouped import resolves to another class
class GroupedResource extends Alias
{
}

class TraitResource extends ResourceObject
{
    // ERROR: trait use
    use SomeTrait;

    public function onGet(): static
    {
        // OK: closure use is not a trait
        $f = function () use ($x) {
        };

        return $this;
    }
}

class FrameworkTraitResource extends ResourceObject
{
    // OK: traits of a framework
    use ResourceInject;
    use \BEAR\Streamer\StreamTransferInject;
}

class AppTraitResource extends ResourceObject
{
    // ERROR: a trait under the application namespace (Fixtures)
    use \Fixtures\Support\PageTrait;

    // ERROR: SomeTrait is the application's; ResourceInject is not reported
    use ResourceInject, SomeTrait {
        SomeTrait::show insteadof ResourceInject;
    }
}

// OK: anonymous class
$anonymous = new class extends AbstractPage {
};
