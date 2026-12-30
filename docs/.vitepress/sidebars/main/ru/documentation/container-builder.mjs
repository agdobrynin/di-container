export default {
    text: 'Сборка контейнера зависимостей',
    link: '/documentation/container-builder/index.md',
    collapsed: true,
    items: [
        {
            text: 'DiContainerBuilder',
            link: 'index.md',
            collapsed: false,
            items: [
                { text: 'Обзор', link: '/documentation/container-builder/index.md' },
                { text: 'Объявление из файлов конфигураций', link: '/documentation/container-builder/methods/load-definitions-from-file.md' },
                { text: 'Объявление через коллекцию', link: '/documentation/container-builder/methods/load-definitions-from-collection.md' },
                { text: 'Регистрация параметров контейнера', link: '/documentation/container-builder/methods/load-parameters.md' },
                { text: 'Объявление через сканирование файловой системы', link: '/documentation/container-builder/methods/import.md' },
                { text: 'Компиляция контейнера', link: '/documentation/container-builder/methods/compile-to-file.md' },
                { text: 'Контекст для файлов конфигураций', link: '/documentation/container-builder/methods/configuration-context.md' },
            ],
        },
        { text: 'Файлы конфигураций', link: '/documentation/container-builder/configuration_files.md' },
        {
            text: 'Конфигуратор определений',
            link: '/documentation/container-builder/definitions-configurator/index.md',
            collapsed: true,
            items: [
                { text: 'Обзор', link: '/documentation/container-builder/definitions-configurator/index.md' },
                { text: 'Объявление и получение определений', link: '/documentation/container-builder/definitions-configurator/get_remove.md' },
                { text: 'Объявление из файлов конфигураций', link: '/documentation/container-builder/definitions-configurator/load.md' },
                { text: 'Управление параметрами контейнера', link: '/documentation/container-builder/definitions-configurator/params.md' },
                { text: 'Контекст для файлов конфигураций', link: '/documentation/container-builder/definitions-configurator/context.md' },
            ],
        },
        { text: 'Динамическое объявление объекта в контейнере', link: '/documentation/container-builder/set.md' },
    ]
}
