<script setup lang="ts">
import axiosInstance from '@/axios';
import { ref } from 'vue';

interface RegisterForm {
    username: string;
    email: string;
    password: string;
    password_confirmation: string;
    country_id: number;
    date_of_birth: Date | null;
    error?: string;
    username_error?: string;
    email_error?: string;
    password_error?: string;
    password_confirmation_error?: string;
}

interface Country {
  id: number;
  country_name: string;
}

const countries = ref<Country[]>([]);

const form = ref<RegisterForm>({
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    country_id: 0,
    date_of_birth: null,
    error: '',
    username_error: '',
    email_error: '',
    password_error: '',
    password_confirmation_error: '',
});

const getCountries = async () => {
    try {
      const response = await axiosInstance.get('/getcountries');
      countries.value = response.data;
      console.log(countries.value);
    } catch (error) {
      console.error(error);
    }
}

const register = async (payload: RegisterForm) => {
    console.log('Register function called');
    try {
        const response = await axiosInstance.post("/register", payload);
        console.log(response.data);
        if (response.status === 201 || response.status === 200) {
            
            localStorage.setItem('auth_token', response.data.api_token);
            localStorage.setItem('csrf_token', response.data.csrf_token);
            localStorage.setItem('user', JSON.stringify(response.data.user));
            
            
            axiosInstance.defaults.headers.common['Authorization'] = `Bearer ${response.data.api_token}`;
            axiosInstance.defaults.headers.common['X-CSRF-TOKEN'] = response.data.csrf_token;
            
            window.location.href = "/ru";
        }
    } catch (error) {
        console.error(error);
        form.value.error = 'Регистрация не удалась. Пожалуйста, попробуйте снова.';
    }
};

function isValidUsername(username: string): boolean {
    const MAX_USERNAME_LENGTH = 20;
    const MIN_USERNAME_LENGTH = 3;
    
    const isInvalidInput =
        !username || username.length === 0 || username.length < MIN_USERNAME_LENGTH || username.length > MAX_USERNAME_LENGTH;

    const usernameRegex = /^[a-zA-Z0-9_]{3,20}$/;

    if (usernameRegex.test(username) && !isInvalidInput) {
        form.value.username_error = '';
        return true;
    } else {
        form.value.username_error = 'Имя пользователя должно содержать от 3 до 20 символов.';
        return false;
    }
}

function isValidEmail(email: string): boolean {
    const MAX_EMAIL_LENGTH = 50;
    const isInvalidInput =
        !email || email.length === 0 || email.length > MAX_EMAIL_LENGTH;

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (emailRegex.test(email) && !isInvalidInput) {
        form.value.email_error = '';
        return true;
    } else {
        form.value.email_error = 'Пожалуйста, введите корректный адрес электронной почты.';
        return false;
    }

}

function isValidPasswordAndConfirmation(password: string, password_confirmation: string): boolean {
    const MAX_PASSWORD_LENGTH = 50;
    const MIN_PASSWORD_LENGTH = 8;
    
    const isInvalidInput =
        !password || password.length === 0 || password.length < MIN_PASSWORD_LENGTH || password.length > MAX_PASSWORD_LENGTH;

    const passwordRegex = /^(?=.*[a-zA-Z])(?=.*\d).{8,50}$/;

    if (passwordRegex.test(password) && !isInvalidInput) {
        form.value.password_error = '';
        if (password_confirmation != password) {
          form.value.password_confirmation_error = 'Пароли не совпадают.';
          return false;
        } else {
          form.value.password_confirmation_error = '';
          return true;
        }
    } else {
        form.value.password_error = 'Пароль должен содержать не менее 8 символов.';
        return false;
    }
}

function validateForm(form: RegisterForm){
  let validusername = isValidUsername(form.username);
  let validEmail = isValidEmail(form.email);
  let validPasswordAndConfirmation = isValidPasswordAndConfirmation(form.password, form.password_confirmation);

  if (validusername && validEmail && validPasswordAndConfirmation) {
    register(form);
  }
}

getCountries();
</script>

<template>
<body>
    <nav>
        <div id="logo">
            <img src="../../../images/nav_images/vinyl_icon.svg">
            <p><RouterLink to="/ru">MusicVault</RouterLink></p>
        </div>
        <RouterLink to="/ru/login">Войти</RouterLink>
       
    </nav>

    <main>
            <h1>Регистрация</h1>
            <form id="sign_up_form" @submit.prevent="register(form)"  method="post">
                <p v-if="form.error" style="color: red;">{{ form.error }}</p>

                <div class="form_parts">
                    <label>Имя пользователя</label>
                    <input name="username" type="text" v-model="form.username">
                    <p v-if="form.username_error" style="color: red;">{{ form.username_error }}</p>
                </div>

                <div class="form_parts">
                    <label>Email</label>
                    <input name="email" type="email" v-model="form.email">
                    <p v-if="form.email_error" style="color: red;">{{ form.email_error }}</p>
                </div>

                <div class="form_parts">
                    <label>Пароль</label>
                    <input name="password" type="password" v-model="form.password">
                    <p v-if="form.password_error" style="color: red;">{{ form.password_error }}</p>
                </div>

                <div class="form_parts">
                    <label>Подтверждение пароля</label>
                    <input name="password_confirmation" type="password" v-model="form.password_confirmation">
                    <p v-if="form.password_confirmation_error" style="color: red;">{{ form.password_confirmation_error }}</p>
                </div>

                <div class="form_parts">
                    <label>Страна</label>
                    <select class="album_input" name="country" v-model="form.country_id">
                      <option value="" disabled>Выберите страну</option>
                      <option v-for="country in countries" :key="country.id" :value="country.id">{{ country.country_name }}</option>
                    </select>
                </div>

                <div class="form_parts">
                    <label>Дата рождения</label>
                    <input name="date_of_birth" type="date" v-model="form.date_of_birth">
                </div>

                <div class="form_parts">
                    <input id="submit_btn" type="submit" value="Регистрация">
                </div>

            </form>
    </main>
    
    <footer>
        <div id="footer_wrapper">
        <div id="footer_top">
            <div id="footer_info">
                <div id="footer_logo">
                    <img src="../../../images/footer_images/vinyl_icon.svg">
                    <p>MusicVault</p>
                </div>
                <p id="footer_info_text">
                    Ваш главный ресурс для музыкальных записей. Открывайте,
                    коллекционируйте и наслаждайтесь музыкой так, как она должна быть
                    услышана.
                </p>

                <div id="icons">
                    <img class="icon" src="../../../images/footer_images/facebook_icon.svg">
                    <img class="icon" src="../../../images/footer_images/instagram_icon.svg">
                    <img class="icon" src="../../../images/footer_images/twitter_icon.svg">
                    <img class="icon" src="../../../images/footer_images/youtube_icon.svg">
                </div>
                
            </div>

            <div>
                <h6>Быстрые ссылки</h6>

                <ul>
                    <li>Новые релизы</li>
                    <li>Предзаказы</li>
                    <li>Товары со скидкой</li>
                    <li>Редкие находки</li>
                    <li>Подарочные карты</li>
                </ul>
            </div>

            <div>
                
                <h6>Жанры</h6>

                <ul>
                    <li>Рок</li>
                    <li>Джаз</li>
                    <li>Электроника</li>
                    <li>Хип-хоп</li>
                    <li>Классика</li>
                </ul>
            </div>

            <div id="subscribe_form">
                <h6>Оставайтесь в курсе</h6>
                <p>Получайте уведомления о новых релизах и эксклюзивных предложениях.</p>

                <form action="" method="post">
                    <input id="email_input" placeholder="Введите ваш email" name="subscription-email" type="email" required>
                    <input id="subscribe_form_submit" type="submit" value="Подписаться">
                </form>
            </div>
        </div>

        
        <div id="footer_bottom">

            <ul>
                <li>Политика конфиденциальности</li>
                <li>Условия использования</li>
                <li>Информация о доставке</li>
                <li>Возвраты</li>
            </ul>

            <p>&copy; 2025 MusicVault. Все права защищены.</p>

        </div>
        </div>
    </footer>
</body>
</template>

<style scoped>
@font-face {
  font-family: Segoe UI Symbol;
  src: url('../../assets/fonts/Segoe-UI-Symbol.ttf');
}

html {
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
  padding: 0;
  margin: 0;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

a {
  text-decoration: none;
  color: #0A0A0A;
}

a:visited {
  color: #0A0A0A;
}


nav {
  display: flex;
  flex-direction: row;
  justify-content: space-between;
  align-items: center;
  margin-left: 200px;
  margin-right: 200px;
  padding: 0;
  font-size: 19.53px;
  line-height: 28px;
  letter-spacing: -0.5px;
  color: #0A0A0A;
}

#logo {
  display: flex;
  flex-direction: row;
  gap: 5px;
  font-size: 19.53px;
  line-height: 28px;
  letter-spacing: -0.5px;
}

li {
  list-style: none;
}

ul {
  padding: 0;
}

main {
  width: fit-content;
  padding-top: 65px;
  padding-bottom: 65px;
  margin: 0 auto;
}

main h1 {
  text-align: center;
  font-weight: normal;
  line-height: 28px;
  letter-spacing: -0.5px;
}

#sign_up_form {
  display: flex;
  flex-direction: column;
  width: fit-content;
  align-items: center;
}

#sign_up_form input {
  width: 380px;
  height: 50px;
  border-style: solid;
  border-color: #000000;
  border-radius: 8px;
  border-width: 1px;
  padding: 1px 2px;
}

#sign_up_form select {
  width: 385.6px;
  height: 53.6px;
  border-style: solid;
  border-color: #000000;
  border-radius: 8px;
  border-width: 1px;
  padding: 1px 2px;
}

#sign_up_form label {
  line-height: 28px;
  letter-spacing: -0.5px;
  margin-left: 10px;
  margin-top: 6px;
  margin-bottom: 6px;
  color: #C3C3C3;
}

#submit_btn {
  min-width: 386px;
  min-height: 54px;
  margin-top: 50px;
  background-color: #000000;
  color: #E4E4E4;
  font-size: 18px;
  font-weight: normal;
  line-height: 28px;
  letter-spacing: -0.5px;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.form_parts {
  display: flex;
  flex-direction: column;
  width: fit-content;
}

form {
  display: flex;
  flex-direction: column;
}

footer {
  border-top: solid #ECECF0 1px;
}

footer h6 {
  font-size: 16px;
  margin-top: 15px;
  line-height: 24px;
}

#footer_wrapper {
  width: 1550px;
  margin: 0 auto;
  padding-left: 15px;
  padding-right: 15px;
  padding-top: 50px;
  padding-bottom: 50px;
}


#footer_top {
  display: flex;
  flex-direction: row;
  padding-bottom: 20px;
  margin: 0 auto;
  border-bottom: solid #ECECF0 1px;
}

#footer_info {
  display: flex;
  flex-direction: column;
  width: 357px;
  font-size: 13.89px;
  line-height: 20px;
  letter-spacing: 0px;
  color: #717182;
}

#footer_info_text {
  width: 317.84px;
  height: 54px;
  margin-bottom: 20px;
}

#footer_info p {
  margin-top: 15px;
}

#footer_logo {
  display: flex;
  flex-direction: row;
  align-items: center;
  font-size: 17.72px;
  font-weight: normal;
  line-height: 28px;
  letter-spacing: -0.5px;
  gap: 5px;
  color: #0A0A0A;
}

#footer_logo img {
  width: 24px;
  height: 24px;
}

#icons {
  display: flex;
  flex-direction: row;
  gap: 8px;
}

.icon {
  width: 16px;
  height: 16px;
  padding: 6px;
  border: #ECECF0 solid 1px;
  border-radius: 8px;
}

#footer_top ul {
  width: 366px;
  font-size: 14px;
  line-height: 20px;
  letter-spacing: 0px;
  color: #717182;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

#subscribe_form p {
  color: #717182;
  line-height: 20px;
  letter-spacing: 0px;
}

#email_input {
  background-color: #F3F3F5;
  border-style: none;
  width: 366px;
  height: 36px;
  color: #717182;
  padding: 0px 0px 0px 10px;
  border-radius: 8px;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  font-size: 14px;
}

#subscribe_form_submit {
  margin-top: 5px;
  width: 376px;
  height: 32px;
  border-style: none;
  border-radius: 8px;
  background-color: #030213;
  color: #E4E4E4;
  font-size: 14px;
  line-height: 20px;
  letter-spacing: 0px;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

#footer_bottom {
  display: flex;
  flex-direction: row;
  justify-content: space-between;
  font-size: 14px;
  line-height: 20px;
  letter-spacing: 0px;
  color: #717182;
  margin-top: 40px;
}

#footer_bottom ul {
  display: flex;
  flex-direction: row;
  gap: 24px;
}
</style>
