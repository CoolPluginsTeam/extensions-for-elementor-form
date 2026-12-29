class DateFieldInputHandler extends elementorModules.frontend.handlers.Base {

    getDefaultSettings() {
        return {
            selectors: {
                calInput: '.cool-form-field-type-date',
                calDiv: '.is-field-type-date',
                form: '.cool-form'
            },
        };
    }

    getDefaultElements() {
        const selectors = this.getSettings('selectors');
        return {
            $calInput: this.$element.find(selectors.calInput),
            $calDiv: this.$element.find(selectors.calDiv),
            $form: this.$element.find(selectors.form),
        };
    }

    bindEvents() {
        this.initFlatpickr();
    }    

    initFlatpickr() {
        const { $calDiv } = this.getDefaultElements();
        if ($calDiv.length && typeof flatpickr !== 'undefined') {
            $calDiv.each(function () {
                const $input = jQuery(this).find('input.cool-form-field-type-date, input[type="date"]').first();
                if ($input.length) {
                    if(!$input.hasClass('cool-form-use-native')){
                        const minDate = $input[0].min;
                        const maxDate = $input[0].max;
                        flatpickr($input[0], {
                            enableTime: false,
                            dateFormat: "Y-m-d",
                            minDate: minDate,
                            maxDate: maxDate,
                            prevArrow: '<svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 17 17"><path d="M5.207 8.471l7.146 7.147-0.707 0.707-7.853-7.854 7.854-7.853 0.707 0.707-7.147 7.146z"></path></svg>',
                            nextArrow: '<svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 17 17"><path d="M13.207 8.472l-7.854 7.854-0.707-0.707 7.146-7.146-7.146-7.148 0.707-0.707 7.854 7.854z"></path></svg>'
                        });
                    }
                }
            });
        }
    }
}

jQuery(window).on('elementor/frontend/init', () => {
    const calHandler = ($element) => {
        elementorFrontend.elementsHandler.addHandler(DateFieldInputHandler, {
            $element,
        });
    };
  
    elementorFrontend.hooks.addAction('frontend/element_ready/cool-form.default', calHandler);
}); 




