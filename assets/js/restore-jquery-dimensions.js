import $ from 'jquery';
import { jqueryDimensions } from './preserve-jquery-dimensions.js';

$.fn.innerWidth = jqueryDimensions.innerWidth;
$.fn.innerHeight = jqueryDimensions.innerHeight;
$.fn.outerWidth = jqueryDimensions.outerWidth;
$.fn.outerHeight = jqueryDimensions.outerHeight;
