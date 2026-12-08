export default {
    text: 'Building the dependency container',
    link: '/documentation/container-builder/index.md',
    collapsed: true,
    items: [
        {
            text: 'DiContainerBuilder',
            link: '/documentation/container-builder/index.md',
            collapsed: false,
            items: [
                { text: 'Overview', link: '/documentation/container-builder/index.md' },
                { text: 'Declaring definitions in configuration files', link: '/documentation/container-builder/methods/load-definitions-from-file.md' },
                { text: 'Declaration via a collection', link: '/documentation/container-builder/methods/load-definitions-from-collection.md' },
                { text: 'Registration of container parameters', link: '/documentation/container-builder/methods/load-parameters.md' },
                { text: 'Registering PHP classes in a container from the file system', link: '/documentation/container-builder/methods/import.md' },
                { text: 'Container compilation', link: '/documentation/container-builder/methods/compile-to-file.md' },
                { text: 'Context for configuration files', link: '/documentation/container-builder/methods/configuration-context.md' },
            ],
        },
        { text: 'Definition configuration files', link: '/documentation/container-builder/configuration_files.md' },
        {
            text: 'Definition Configurator',
            link: '/documentation/container-builder/definitions-configurator/index.md',
            collapsed: true,
            items: [
                { text: 'Overview', link: '/documentation/container-builder/definitions-configurator/index.md' },
                { text: 'Declaring and retrieving container definitions', link: '/documentation/container-builder/definitions-configurator/get_remove.md' },
                { text: 'Declaring definitions from configuration files', link: '/documentation/container-builder/definitions-configurator/load.md' },
                { text: 'Managing container parameters', link: '/documentation/container-builder/definitions-configurator/params.md' },
                { text: 'Context for configuration files', link: '/documentation/container-builder/definitions-configurator/context.md' },
            ],
        },
        { text: 'Dynamic declaration of an object within a container', link: '/documentation/container-builder/set.md' },
    ]
}
