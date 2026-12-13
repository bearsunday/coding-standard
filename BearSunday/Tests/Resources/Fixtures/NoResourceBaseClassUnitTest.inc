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

class HookResource extends ResourceObject
{
    public array $items {
        get {
            // OK: the use of a closure in a property hook is not a trait
            $f = function () use ($x) {
                return $x;
            };

            return [$f()];
        }
    }
}

class CommentedTraitResource extends ResourceObject
{
    // OK: a comment in the use statement is not part of a name
    use /* c */ \BEAR\Streamer\StreamTransferInject;
    use ResourceInject, // first
        \BEAR\Sunday\Inject\AppInject;
}

use BEAR\Resource\ResourceObject /* c */ as Ro;

// OK: a comment in an import is not part of the name
class CommentedImportResource extends Ro
{
}

// OK: class names are case-insensitive
class LowerCaseResource extends \bear\resource\resourceobject
{
}

class LowerCaseTraitResource extends ResourceObject
{
    // ERROR: the application namespace matches without case
    use \fixtures\Support\PageTrait;
}

// ERROR: a comment after extends does not hide the parent
class CommentedParentResource extends /* c */ AbstractPage
{
}

class RelativeTraitResource extends ResourceObject
{
    // ERROR: namespace\ resolves to the current namespace
    use namespace\PageTrait;
}

// No error: a const or function member of a group import is not a class alias
use BEAR\Resource\{ResourceObject as GroupedRo, const X as GroupedRo, function f as GroupedRo};

class MixedGroupResource extends GroupedRo
{
}
