---
title: Tag attribute
outline: [2,4]
---
### Tag attribute { #tag }

The `\Kaspi\DiContainer\Attributes\Tag` attribute declares a tag and metadata for a PHP class.

Attribute configuration:
- `\Attribute::TARGET_CLASS`
- `\Attribute::IS_REPEATABLE`

Attribute signature:

```php
\Kaspi\DiContainer\Attributes\Tag::__construct(
    string $name,
    array $options = [],
    int|null|string $priority = null,
    ?string $priorityMethod = null
)
```

Parameters:
- `$name` – the name of the tag.
- `$options` – the tag's metadata.
- `$priority` – the priority of the tag.
- `$priorityMethod` – the "priority method."

> [!TIP]
> - Documentation section: [description of working with tags](/en/documentation/tags/index.md).
> - Documentation section: [tag metadata](/en/documentation/tags/tag-metadata.md).

### Metadata and container parameter placeholder { #metadata-placeholder }

In the `$options`, `$priority`, and `$priorityMethod` attribute parameters, the value can be represented by a [placeholder from container parameters](/documentation/container-parameters/expression_in_params.md). It is important to note that the value resolved from the placeholder must match the expected type for that attribute parameter.

Example of setting values using the `\Kaspi\DiContainer\Attributes\Tag` attribute:

<<< @/_code/Tags/src/Services/FooTagPlaceholder.php [Foo.php]

<!--@include: ../_include/term_notes.md-->
