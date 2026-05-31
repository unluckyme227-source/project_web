// Словарь ошибок для каждого поля формы
const fielderrors = {
    name: "ФИО должно быть полностью на кириллице: фамилия, имя и отчество, разделённые пробелами. Разрешены только буквы, минимум три слова (например: Петров Иван Сергеевич).",
    phone: "Укажите номер телефона в формате +XXXXXXXXXXX. Допустимы только цифры после знака '+'.",
    email: "Введите действительный адрес электронной почты в формате username@domain.com. Разрешены буквы, цифры, точки, дефисы и символ '@'.",
    dob: "Укажите дату рождения в формате ГГГГ-ММ-ДД (например: 2000-01-01).",
    gender: "Поле обязательно. Выберите «М» (мужской) или «Ж» (женский).",
    languages: "Выберите как минимум один язык программирования из предложенного списка. Допускается множественный выбор.",
    bio: "Поле может содержать буквы (кириллица и латиница), цифры, пробелы и символы: \";,.:-!?\".",
    contract: "Для продолжения требуется подтверждение согласия с условиями — установите флажок."
};

document.addEventListener("DOMContentLoaded", function() {
    const forma = document.getElementById("forma");
    if (!forma) {
        console.error("Форма с id='forma' не найдена");
        return;
    }

    // Функция добавления блоков ошибок
    const addErrors = (form) => {
        for (const [field, message] of Object.entries(fielderrors)) {
            // Поле languages в форме называется languages[] (с квадратными скобками)
            let input = form.querySelector(`[name="${field}"]`);
            if (!input && field === 'languages') {
                input = form.querySelector(`[name="languages[]"]`);
            }
            if (!input && field === 'contract') {
                input = form.querySelector(`[name="contract"]`);
            }
            if (!input) {
                console.warn(`Поле с name="${field}" не найдено`);
                continue;
            }

            const errorEl = document.createElement("p");
            errorEl.className = "error-message";
            errorEl.textContent = message;
            errorEl.dataset.for = field;
            errorEl.style.color = "red";
            errorEl.style.fontSize = "0.9rem";
            errorEl.style.display = "none";
            input.parentNode.insertBefore(errorEl, input);
        }
    };

    addErrors(forma);

    forma.addEventListener("submit", (e) => {
        e.preventDefault();

        // Сброс предыдущих ошибок
        forma.querySelectorAll('.error').forEach(input => input.classList.remove('error'));
        forma.querySelectorAll('.error-message').forEach(el => el.style.display = 'none');

        const formData = new FormData(forma);
        const validationResult = validate(formData);

        if (validationResult) {
            showErrors(forma, validationResult);
        } else {
            // Подготовка данных к отправке
            const formObject = {};
            for (let [key, value] of formData.entries()) {
                if (key === 'languages[]') {
                    if (!formObject.languages) formObject.languages = [];
                    formObject.languages.push(value);
                } else if (key === 'contract') {
                    formObject.contract = value === 'on';
                } else {
                    formObject[key] = value;
                }
            }
            // Если languages не выбран – будет пустой массив
            if (!formObject.languages) formObject.languages = [];

            fetch(forma.action, {
                method: forma.method,
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(formObject),
            })
            .then(res => res.json())
            .then(data => {
                if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                } else if (data.success === false) {
                    // Если сервер вернул ошибки (например, дубликат email) – показываем
                    alert("Ошибка: " + (data.message || "Не удалось сохранить заявку"));
                }
            })
            .catch(err => console.error("Fetch error:", err));
        }
    });
});

// Отображение ошибок под соответствующими полями
const showErrors = (form, errors) => {
    for (const [field, message] of Object.entries(errors)) {
        let input = form.querySelector(`[name="${field}"]`);
        if (!input && field === 'languages') {
            input = form.querySelector(`[name="languages[]"]`);
        }
        if (!input && field === 'contract') {
            input = form.querySelector(`[name="contract"]`);
        }
        const errorEl = form.querySelector(`.error-message[data-for="${field}"]`);
        if (input && errorEl) {
            input.classList.add('error');
            errorEl.style.display = 'block';
        } else {
            console.warn(`Не найдены элементы для поля: ${field}`);
        }
    }
};

// Валидация полей формы
const validate = (data) => {
    const errors = {};

    // ФИО
    const name = data.get("name");
    if (!name) {
        errors.name = "Name is required";
    } else if (!/^[a-zA-Zа-яА-ЯёЁ]{1,}\s[a-zA-Zа-яА-ЯёЁ]{1,}\s[a-zA-Zа-яА-ЯёЁ]{1,}$/.test(name)) {
        errors.name = "Invalid name";
    }

    // Телефон
    const phone = data.get("phone");
    if (!phone) {
        errors.phone = "Tel is required";
    } else if (!/^\+[0-9]{1,29}$/.test(phone)) {
        errors.phone = "Invalid phone";
    }

    // Email
    const email = data.get("email");
    if (!email) {
        errors.email = "Email is required";
    } else if (!/^[A-Za-z0-9._%+-]{1,30}@[A-Za-z0-9.-]{1,20}\.[A-Za-z]{1,10}$/.test(email)) {
        errors.email = "Invalid email";
    }

    // Дата рождения
    const dob = data.get("dob");
    if (!dob) {
        errors.dob = "Date is required";
    } else if (!/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/.test(dob)) {
        errors.dob = "Invalid date";
    } else {
        // Можно добавить проверку возраста (например, 18 лет), но здесь не обязательно
    }

    // Пол
    const gender = data.get("gender");
    if (!["male", "female"].includes(gender)) {
        errors.gender = "Invalid gender";
    }

    // Языки (передаются как несколько values с ключом languages[])
    const languages = data.getAll("languages[]");
    if (languages.length === 0) {
        errors.languages = "Favourite langs are required";
    }

    // Согласие
    const contract = data.get("contract");
    if (contract !== "on") {
        errors.contract = "Invalid contract checkbox";
    }

    // Биография (опционально)
    const bio = data.get("bio");
    if (bio && !/^[A-Za-zА-Яа-яЁё;,.:0-9\-!?""\s]{0,}$/.test(bio)) {
        errors.bio = "Invalid Bio";
    }

    return Object.keys(errors).length === 0 ? null : errors;
};
