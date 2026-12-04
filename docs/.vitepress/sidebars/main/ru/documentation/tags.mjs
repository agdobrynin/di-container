export default {
    text: 'Теги',
    link: '/documentation/tags/index.md',
    collapsed: true,
    items: [
        { text: 'Обзор', link: '/documentation/tags/index.md' },
        { text: 'Объявление тега в файлах конфигураций', link: '/documentation/tags/php-definition-tag.md' },
        { text: 'Объявление тега через атрибут', link: '/documentation/tags/attribute-definition-tag.md' },
        { text: 'PHP интерфейс как имя тега', link: '/documentation/tags/interface-as-tag.md' },
        { text: 'Исключение элементов из коллекции', link: '/documentation/tags/exclide-from-collection.md' },
        {
            text: 'Приоритет элементов коллекции',
            link: '/documentation/tags/collection-priority/index.md',
            collapsed: true,
            items: [
                { text: 'Обзор', link: '/documentation/tags/collection-priority/index.md' },
                { text: 'Приоритет тега', link: '/documentation/tags/collection-priority/priority-by-tag.md' },
                { text: '«Метод-приоритета» тега', link: '/documentation/tags/collection-priority/priority-by-method.md' },
                { text: '«Метод-приоритета» по умолчанию', link: '/documentation/tags/collection-priority/priority-by-method-default.md' },
            ],
        },
        {
            text: 'Идентификаторы элементов коллекции',
            link: '/documentation/tags/using-collecton-key/index.md',
            collapsed: true,
            items: [
                { text: 'Обзор', link: '/documentation/tags/using-collecton-key/index.md' },
                { text: 'Идентификатор элемента как целое число', link: '/documentation/tags/using-collecton-key/key-as-int.md' },
                { text: 'Идентификатор элемента в метаданных тега', link: '/documentation/tags/using-collecton-key/key-in-metadata.md' },
                { text: '«Метод идентификатора» элемента коллекции', link: '/documentation/tags/using-collecton-key/key-from-method.md' },
                { text: '«Метод идентификатора» элемента коллекции по умолчанию', link: '/documentation/tags/using-collecton-key/key-from-method-default.md' },
                { text: 'Совпадение идентификаторов элементов в коллекции', link: '/documentation/tags/using-collecton-key/keys-equals.md' },
            ],
        },
        { text: 'Соглашение по именованию тегов и мета-данных', link: '/documentation/tags/naming-convention.md' },
        { text: 'Метаданные тега', link: '/documentation/tags/tag-metadata.md' },
    ],
}
