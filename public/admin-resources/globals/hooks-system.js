// JS Hooks System
const hooks = {
    filters: {}
};

window.addFilter = function (tag, callback, priority = 10) {
    if ( !hooks.filters[tag] ) {
        hooks.filters[tag] = [];
    }
    hooks.filters[tag].push( { callback, priority } );
    hooks.filters[tag].sort( (a, b) => a.priority - b.priority );

    if ( tag === 'valpress_block_input_html' && window.doAction ) {
        window.doAction( 'valpress_block_input_html_changed' );
    }
};

window.applyFilters = function (tag, value, ...args) {
    if ( !hooks.filters[tag] ) {
        return value;
    }
    let result = value;
    hooks.filters[tag].forEach( filter => {
        result = filter.callback( result, ...args );
    } );
    return result;
};

const actionHooks = {
    actions: {}
};

window.addAction = function (tag, callback, priority = 10) {
    if ( !actionHooks.actions[tag] ) {
        actionHooks.actions[tag] = [];
    }
    actionHooks.actions[tag].push( { callback, priority } );
    actionHooks.actions[tag].sort( (a, b) => a.priority - b.priority );
};

window.doAction = function (tag, ...args) {
    if ( !actionHooks.actions[tag] ) {
        return;
    }
    actionHooks.actions[tag].forEach( action => {
        action.callback( ...args );
    } );
};
