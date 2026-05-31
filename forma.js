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

    // Функция добавления блоков ошибок (принимает форму)
    const addErrors = (form) => {
        for (const [field, message] of Object.entries(fielderrors)) {
            const input = form.querySelector(`[name="${field}"]`);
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

        // Сброс ошибок
        forma.querySelectorAll('.error').forEach(input => input.classList.remove('error'));
        forma.querySelectorAll('.error-message').forEach(el => el.style.display = 'none');

        const formData = new FormData(forma);
        const validationResult = validate(formData);

        if (validationResult) {
            showErrors(forma, validationResult);
        } else {
            const formObject = Object.fromEntries(formData.entries());
            formObject.languages = formData.getAll("languages");
            formObject.contract = formData.get("contract") || null;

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
                }
            })
            .catch(err => console.error("Fetch error:", err));
        }
    });
});

const showErrors = (form, errors) => {
    for (const [field, message] of Object.entries(errors)) {
        const input = form.querySelector(`[name="${field}"]`);
        const errorEl = form.querySelector(`.error-message[data-for="${field}"]`);
        if (input && errorEl) {
            input.classList.add('error');
            errorEl.style.display = 'block';
        } else {
            console.warn(`Не найдены элементы для поля: ${field}`);
        }
    }
};

const validate = (data) => {
    const errors = {};

    if (!data.get("name") || !/^[a-zA-Zа-яА-ЯёЁ]{1,}\s[a-zA-Zа-яА-ЯёЁ]{1,}\s[a-zA-Zа-яА-ЯёЁ]{1,}$/.test(data.get("name"))) {
        errors.name = "Invalid name";
    }

    if (!data.get("phone") || !/^\+[0-9]{1,29}$/.test(data.get("phone"))) {
        errors.phone = "Invalid phone";
    }

    if (!data.get("email") || !/^[A-Za-z0-9._%+-]{1,30}@[A-Za-z0-9.-]{1,20}\.[A-Za-z]{1,10}$/.test(data.get("email"))) {
        errors.email = "Invalid email";
    }

    if (!data.get("dob") || !/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/.test(data.get("dob"))) {
        errors.dob = "Invalid date";
    }

    if (!["male", "female"].includes(data.get("gender"))) {
        errors.gender = "Invalid gender";
    }

    if (data.getAll("languages")?.length === 0) {
        errors.languages = "Favourite langs are required";
    }

    if (data.get("contract") !== "on") {
        errors.contract = "Invalid contract checkbox";
    }

    if (data.get("bio") && !/^[A-Za-zА-Яа-яЁё;,.:0-9\-!?""\s]{0,}$/.test(data.get("bio"))) {
        errors.bio = "Invalid Bio";
    }

    return Object.keys(errors).length === 0 ? null : errors;
};
