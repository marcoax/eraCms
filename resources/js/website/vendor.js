/**
 * First we will load all of this project's JavaScript dependencies which
 * includes Vue and other libraries. It is a great starting point when
 * building robust, powerful web applications using Vue and Laravel.
 */

import './bootstrap';


import Swiper from 'swiper/bundle';
// import styles bundle
import 'swiper/css/bundle';
window.Swiper = Swiper;

import '../../sass/website/vendor.scss';

import gMap from '../plugins/gmaps';
window.gMap = gMap;
import Cookies from 'js-cookie';
window.Cookies = Cookies;
// GLightbox integration
import GLightbox from 'glightbox';
import 'glightbox/dist/css/glightbox.css';
window.GLightbox = GLightbox;


import * as FilePond from 'filepond';
import 'filepond/dist/filepond.min.css';
import 'filepond-plugin-image-preview/dist/filepond-plugin-image-preview.css';


window.FilePond = FilePond;
import FilePondPluginFileValidateSize from 'filepond-plugin-file-validate-size';
window.FilePondPluginFileValidateSize = FilePondPluginFileValidateSize;
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type';
window.FilePondPluginFileValidateType = FilePondPluginFileValidateType;
import FilePondPluginImageExifOrientation from 'filepond-plugin-image-exif-orientation';
window.FilePondPluginImageExifOrientation = FilePondPluginImageExifOrientation;
import FilePondPluginImagePreview from 'filepond-plugin-image-preview';
window.FilePondPluginImagePreview = FilePondPluginImagePreview;
import FilePondPluginImageCrop from 'filepond-plugin-image-crop';
window.FilePondPluginImageCrop = FilePondPluginImageCrop;
import FilePondPluginImageResize from 'filepond-plugin-image-resize';
window.FilePondPluginImageResize = FilePondPluginImageResize;
import FilePondPluginImageTransform from 'filepond-plugin-image-transform';
window.FilePondPluginImageTransform = FilePondPluginImageTransform;
import FilePondPluginImageValidateSize from 'filepond-plugin-image-validate-size';
window.FilePondPluginImageValidateSize = FilePondPluginImageValidateSize;
import FilePondPluginImageEdit from 'filepond-plugin-image-edit';
window.FilePondPluginImageEdit = FilePondPluginImageEdit;


/*import fancybox from '@fancyapps/fancybox';
window.fancybox = fancybox;*/



