export default {
    text: 'Tags',
    link: '/documentation/tags/index.md',
    collapsed: true,
    items: [
        { text: 'Overview', link: '/documentation/tags/index.md' },
        { text: 'Declaring a tag in configuration files', link: '/documentation/tags/php-definition-tag.md' },
        { text: 'Declaring a tag via an attribute', link: '/documentation/tags/attribute-definition-tag.md' },
        { text: 'PHP interface as a tag name', link: '/documentation/tags/interface-as-tag.md' },
        { text: 'Removing elements from a collection', link: '/documentation/tags/exclide-from-collection.md' },
        {
            text: 'Priority of collection elements',
            link: '/documentation/tags/collection-priority/index.md',
            collapsed: true,
            items: [
                { text: 'Overview', link: '/documentation/tags/collection-priority/index.md' },
                { text: 'Tag priority', link: '/documentation/tags/collection-priority/priority-by-tag.md' },
                { text: 'Tag priority method', link: '/documentation/tags/collection-priority/priority-by-method.md' },
                { text: 'Default priority method', link: '/documentation/tags/collection-priority/priority-by-method-default.md' },
            ],
        },
        {
            text: 'Collection element identifiers',
            link: '/documentation/tags/using-collecton-key/index.md',
            collapsed: true,
            items: [
                { text: 'Overview', link: '/documentation/tags/using-collecton-key/index.md' },
                { text: 'Element identifier as an integer', link: '/documentation/tags/using-collecton-key/key-as-int.md' },
                { text: 'Element identifier in tag metadata', link: '/documentation/tags/using-collecton-key/key-in-metadata.md' },
                { text: 'Collection\'s identifier method', link: '/documentation/tags/using-collecton-key/key-from-method.md' },
                { text: 'Default "identifier method" for a collection element', link: '/documentation/tags/using-collecton-key/key-from-method-default.md' },
                { text: 'Intersection of element identifiers in a collection', link: '/documentation/tags/using-collecton-key/keys-equals.md' },
            ],
        },
        { text: 'Tag metadata', link: '/documentation/tags/tag-metadata.md' },
        { text: 'Naming convention for tags and metadata', link: '/documentation/tags/naming-convention.md' },
    ],
}
