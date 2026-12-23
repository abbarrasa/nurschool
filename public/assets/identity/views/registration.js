import { createApp } from '../../vue.esm-browser.prod.js';
import { localizedRequest } from '../../shared/services/i18n.js';
import { prepareVerificationNavigation } from '../services/verification-navigation.js';
import { createRegistrationForm } from '../components/registration-form.js';

const root = document.querySelector('#registration-app');
const verifying = window.location.pathname === '/verify-account';
const navigation = prepareVerificationNavigation(window.location, window.history, document.querySelectorAll('.language-switcher a[data-locale]'), verifying);
createApp(createRegistrationForm(JSON.parse(root.dataset.messages), localizedRequest(document.documentElement.lang), navigation.token, navigation.clear, verifying)).mount(root);
