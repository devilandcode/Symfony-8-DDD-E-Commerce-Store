import $ from 'jquery';

// jQuery UI 1.8 replaces these and its no-argument getter returns the collection under jQuery 3.
export const jqueryDimensions = {
    innerWidth: $.fn.innerWidth,
    innerHeight: $.fn.innerHeight,
    outerWidth: $.fn.outerWidth,
    outerHeight: $.fn.outerHeight,
};
