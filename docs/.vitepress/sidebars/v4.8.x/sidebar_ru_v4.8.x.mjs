import containerBuilder from "../main/ru/documentation/container-builder.mjs";
import containerConfig from "../main/ru/documentation/container-config.mjs";
import phpDefinition from "../main/ru/documentation/php-definition.mjs";
import attributeDefinition from "../main/ru/documentation/attribute-definition.mjs";
import call from "../main/ru/documentation/call.mjs";
import tags from "../main/ru/documentation/tags.mjs";
import containerParameters from "../main/ru/documentation/container-parameters.mjs";
import runtimeDefinition from "../main/ru/documentation/runtime-definition.mjs";
import factories from "../main/ru/documentation/factories.mjs";
import containerReset from "../main/ru/documentation/container-reset.mjs";
import objectResetters from "../main/ru/documentation/object-resetters.mjs";
import lazyInjection from "../main/ru/documentation/lazy-injection.mjs";
import autowireSetup from "../main/ru/cookbook/autowire-setup.mjs";
import injectInterface from "../main/ru/cookbook/inject-interface.mjs";
import injectVariadicParams from "../main/ru/cookbook/inject-variadic-params.mjs";
import injectUnionTypeParams from "../main/ru/cookbook/inject-union-type-params.mjs";
import resolveVendorInterface from "../main/ru/cookbook/resolve-vendor-interface.mjs";

export default {
    '/v4.8.x/documentation/': [
        {
            text: 'Руководство',
            collapsed: false,
            items: [
                { text: 'Обзор', link: '/documentation/index.md' },
                {...containerBuilder},
                {...containerConfig},
                {...phpDefinition},
                {...attributeDefinition},
                {...call},
                {...tags},
                {...containerParameters},
                {...runtimeDefinition},
                {...factories},
                {...containerReset},
                {...objectResetters},
                {...lazyInjection},
            ]
        }
    ],
    '/v4.8.x/cookbook/': [
        {
            text: 'Рецепты',
            collapsed: false,
            items: [
                { text: 'Обзор', link: '/cookbook/index.md' },
                {...autowireSetup},
                {...injectInterface},
                {...injectVariadicParams},
                {...injectUnionTypeParams},
                {...resolveVendorInterface},
            ],
        },
    ],
};
