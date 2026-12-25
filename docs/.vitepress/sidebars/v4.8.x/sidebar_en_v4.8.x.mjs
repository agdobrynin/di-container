import containerBuilder from "../main/en/documentation/container-builder.mjs";
import containerConfig from "../main/en/documentation/container-config.mjs";
import phpDefinition from "../main/en/documentation/php-definition.mjs";
import attributeDefinition from "../main/en/documentation/attribute-definition.mjs";
import call from "../main/en/documentation/call.mjs";
import tags from "../main/en/documentation/tags.mjs";
import containerParameters from "../main/en/documentation/container-parameters.mjs";
import runtimeDefinition from "../main/en/documentation/runtime-definition.mjs";
import factories from "../main/en/documentation/factories.mjs";
import containerReset from "../main/en/documentation/container-reset.mjs";
import objectResetters from "../main/en/documentation/object-resetters.mjs";
import lazyInjection from "../main/en/documentation/lazy-injection.mjs";
import autowireSetup from "../main/en/cookbook/autowire-setup.mjs";
import injectInterface from "../main/en/cookbook/inject-interface.mjs";
import injectVariadicParams from "../main/en/cookbook/inject-variadic-params.mjs";
import injectUnionTypeParams from "../main/en/cookbook/inject-union-type-params.mjs";
import resolveVendorInterface from "../main/en/cookbook/resolve-vendor-interface.mjs";

export default {
    '/v4.8.x/documentation/': [
        {
            text: 'Manual',
            collapsed: false,
            items: [
                { text: 'Overview', link: '/documentation/index.md' },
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
            text: 'Cookbook',
            collapsed: false,
            items: [
                { text: 'Overview', link: '/cookbook/index.md' },
                {...autowireSetup},
                {...injectInterface},
                {...injectVariadicParams},
                {...injectUnionTypeParams},
                {...resolveVendorInterface},
            ],
        },
    ],
};
