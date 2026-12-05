/*
 * Start Bootstrap - Business Frontpage v5.0.9
 * Copyright 2013-2023 Start Bootstrap. Licensed under MIT.
 *
 * Custom JavaScript added for the Assistence Hard TI contact form.
 */
'use strict';

const form = document.querySelector('#contact-form');
const serviceTrigger = document.querySelector('#service-trigger');
const serviceList = document.querySelector('#service-list');
const serviceTriggerText = document.querySelector('#service-trigger-text');
const serviceCheckboxes = [...document.querySelectorAll('input[name="servicos[]"]')];
const selectedServices = document.querySelector('#selected-services');
const statusBox = document.querySelector('#form-status');
const submitButton = document.querySelector('#submit-button');
const yearElement = document.querySelector('#current-year');

function selectedServiceNames() {
    return serviceCheckboxes
        .filter((checkbox) => checkbox.checked)
        .map((checkbox) => checkbox.value);
}

function updateSelectedServices() {
    const selected = selectedServiceNames();

    serviceTriggerText.textContent = selected.length
        ? `${selected.length} serviço(s) selecionado(s)`
        : 'Selecione uma ou mais opções';

    selectedServices.replaceChildren();
    selected.forEach((name) => {
        const chip = document.createElement('span');
        chip.className = 'service-chip';
        chip.textContent = name;
        selectedServices.append(chip);
    });
}

function closeServiceList() {
    serviceTrigger.setAttribute('aria-expanded', 'false');
    serviceList.hidden = true;
}

serviceTrigger.addEventListener('click', () => {
    const isExpanded = serviceTrigger.getAttribute('aria-expanded') === 'true';
    serviceTrigger.setAttribute('aria-expanded', String(!isExpanded));
    serviceList.hidden = isExpanded;
});

serviceCheckboxes.forEach((checkbox) => {
    checkbox.addEventListener('change', updateSelectedServices);
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('.service-field')) {
        closeServiceList();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeServiceList();
    }
});

if (yearElement) {
    yearElement.textContent = new Date().getFullYear();
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    statusBox.className = 'form-status';
    statusBox.textContent = '';

    if (!form.reportValidity()) return;

    if (selectedServiceNames().length === 0) {
        statusBox.className = 'form-status visible error';
        statusBox.textContent = 'Selecione pelo menos um serviço antes de enviar.';
        serviceTrigger.focus();
        return;
    }

    const originalButtonContent = submitButton.innerHTML;
    submitButton.disabled = true;
    submitButton.textContent = 'Enviando...';

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const texto = await response.text();
        let result;
        try {
            result = JSON.parse(texto);
        } catch {
            console.error('Resposta do servidor:', response.status, texto);
            throw new Error('Resposta inesperada do servidor (status ' + response.status + ').');
        }
        
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Não foi possível processar a solicitação.');
        }

        statusBox.className = `form-status visible ${result.mode === 'local-test' ? 'info' : 'success'}`;
        statusBox.textContent = result.message || 'Sua mensagem foi enviada com sucesso';
        form.reset();
        updateSelectedServices();
        closeServiceList();
    } catch (error) {
        statusBox.className = 'form-status visible error';
        statusBox.textContent = error.message || 'Ocorreu um erro ao enviar. Tente novamente.';
    } finally {
        submitButton.disabled = false;
        submitButton.innerHTML = originalButtonContent;
    }
});