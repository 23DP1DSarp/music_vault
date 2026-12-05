<script setup lang="ts">
import Navbar from '@/components/lv/NavbarLv.vue';
import ShoppingMenu from '@/components/lv/ShoppingMenuLv.vue';
import Footer from '@/components/lv/FooterLv.vue';
import axiosInstance from '@/axios';
import {ref} from 'vue';
import { useRouter } from 'vue-router';

const loading = ref(true);

const router = useRouter();

const user = ref({
    username: '',
    email: '',
});

const albums = ref<{id: number, title: string}[]>([]);

const categories = ref<string[]>([
    'Album',
    'Instrument',
    'Service',
]);

const conditions = ref<string[]>([
    'Good',
    'Used',
    'Bad',
]);

interface SellItemForm {
    title: string;
    category: string;
    quantity: number;
    price: number;
    model: string | null;
    type: string | null;
    duration: number;
    condition: string;
    description: string;
    picture: File | null;
    album_id: number | null;
    title_error?: string;
    category_error?: string;
    quantity_error?: string;
    price_error?: string;
    condition_error?: string;
    album_id_error?: string;
    instrument_model_error?: string;
    instrument_type_error?: string;
    service_duration_error?: string;
}

const item = ref<SellItemForm>({
    title: '',
    category: '',
    quantity: 0,
    price: 0,
    model: null,
    type: null,
    duration: 0,
    condition: '',
    description: '',
    picture: null as File | null,
    album_id: null,
    title_error: '',
    category_error: '',
    quantity_error: '',
    price_error: '',
    condition_error: '',
    album_id_error: '',
    instrument_model_error: '',
    instrument_type_error: '',
    service_duration_error: '',
});


const isLoggedIn = ref(false);

const getUser = async () => {
    try {
        const response = await axiosInstance.get('/user');
        user.value = response.data;
        isLoggedIn.value = true;
        console.log(response.data);
    } catch (error) {
        console.error(error);
        isLoggedIn.value = false;
    } finally {
        loading.value = false;
    }
};

const getAlbums = async () => {
  try {
    const response = await axiosInstance.get('/');
    albums.value = response.data;
    console.log(response.data);
  } catch (error) {
    console.error(error);
  }
}

const handleFileChange = (event: Event) => {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0];
  console.log('Selected file:', file);
  if (file) {
    item.value.picture = file;
  }
};

const sellItem = async (payload: SellItemForm) => {
  try {
    const formData = new FormData();
    Object.entries(payload).forEach(([key, value]) => {
      if (value !== null && value !== undefined) {
        formData.append(key, value as any);
      }
    });
    if (item.value.picture) {
      formData.append('picture', item.value.picture);
    }
    const response = await axiosInstance.post('/sellitem', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    });
    console.log(response.data);
    if (response.status === 200) {
        router.push('/lv');
    }
  } catch (error) {
    console.error(error);
  }
}


function validateForm(item: SellItemForm){
  let validTitle = isValidTitle(item.title);
  let validQuantity = isValidQuantity(item.quantity);
  let validPrice = isValidPrice(item.price);
  let isSelectedCondition = item.condition != '';
  let isCheckedCategoryData = categoryDataCheck(item);

  if (!isSelectedCondition) {
    item.condition_error = 'Lūdzu, izvēlieties stāvokli.';
  } else {
    item.condition_error = '';
  }

  if (validTitle && validQuantity && validPrice && isSelectedCondition && isCheckedCategoryData) {
    sellItem(item);
  }
}


console.log(item.value.album_id);
function isValidTitle(title: string): boolean {
    const MAX_TITLE_LENGTH = 30;

    if (title.length === 0) {
      item.value.title_error = 'Lūdzu, ievadiet nosaukumu.';
      return false;
    } else if (title.length > MAX_TITLE_LENGTH) {
      item.value.title_error = 'Nosaukums nedrīkst pārsniegt 30 rakstzīmes.';
      return false;
    } else {
      item.value.title_error = '';
      return true;
    }
}

function isValidQuantity(quantity: number) {
    const MIN_QUANTITY = 1;

    if (quantity < MIN_QUANTITY) {
      item.value.quantity_error = 'Daudzums nedrīkst būt mazāks par 1.'
      return false;
    } else {
      item.value.quantity_error = '';
      return true;
    }
}

function isValidPrice(price: number) {
    const MIN_PRICE = 0.01;

    if (price < MIN_PRICE) {
      item.value.price_error = 'Cena nedrīkst būt mazāka par 0,01.'
      return false;
    } else {
      item.value.price_error = '';
      return true;
    }
}

function categoryDataCheck(item: SellItemForm) {
    switch (item.category) {
        case 'Album': {
          item.category_error = '';

          if (item.album_id != null && item.album_id > 0) {
            item.album_id_error = '';
            return true;
          } else {
            item.album_id_error = 'Lūdzu, izvēlieties albumu, ar kuru šī prece ir saistīta.';
            return false;
          }
        }
        
        case 'Instrument': {
          item.category_error = '';

          if (item.model == null || item.model == '') {
            item.instrument_model_error = 'Lūdzu, ievadiet instrumenta modeli.';
          } else {
            item.instrument_model_error = '';
          }
          
          if (item.type == null || item.type == '') {
            item.instrument_type_error = 'Lūdzu, ievadiet instrumenta tipu.';
          } else {
            item.instrument_type_error = '';
          }
          
          if ((item.model != null && item.model != '') && (item.type != null && item.type != '')) {
            return true;
          }

          return false;
        }

        case 'Service': {
          item.category_error = '';

          if (item.duration != null && item.duration > 0) {
            item.service_duration_error = '';
            return true;
          } else {
            item.service_duration_error = 'Lūdzu, ievadiet pakalpojuma ilgumu.';
            return false;
          }
        }

        default: {
          item.category_error = 'Lūdzu, izvēlieties kategoriju.';
          return false;
        }
    }
}

getUser();
getAlbums();
</script>

<template>

<body>
    <Navbar />

    <main>
        <ShoppingMenu />

        <h1>Pārdot preci</h1>
        <form id="sell_item" @submit.prevent="sellItem(item)" method="POST" enctype="multipart/form-data">
                <div id="form_wrapper">
                    <div id="input_side">
                        <label>Nosaukums</label>
                        <input class="album_input" v-model="item.title" name="title" type="text">
                        <label>Kategorija</label>
                        <select class="album_input" name="category" v-model="item.category">
                          <option value="" disabled>Izvēlieties kategoriju</option>
                          <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                        </select>
                        <label v-show="item.category === 'Album'">Albuma nosaukums</label>
                        <select class="album_input" name="album_id" v-model="item.album_id" v-show="item.category === 'Album'">
                          <option value="" disabled>Izvēlieties albumu</option>
                          <option v-for="album in albums" :key="album.id" :value="album.id">{{ album.title }}</option>
                        </select>
                        <div v-show="item.category === 'Instrument'">
                        <label>Modelis</label>
                        <input class="album_input" v-model="item.model" name="model" type="text">

                        <label>Tips</label>
                        <input class="album_input" v-model="item.type" name="type" type="text">
                        </div>


                        <label v-show="item.category !== 'Service'">Daudzumus</label>
                        <input class="album_input" v-show="item.category !== 'Service'" v-model.number="item.quantity" name="quantity" type="number" >
                        <label>Cena</label>
                        <input class="album_input" v-model.number="item.price" name="price" type="number" step="0.01">
                        <label v-show="item.category !== 'Service'">Stāvoklis</label>
                        <select v-show="item.category !== 'Service'" class="album_input" name="condition" v-model="item.condition">
                          <option value="" disabled>Izvēlieties stāvokli</option>
                          <option v-for="condition in conditions" :key="condition" :value="condition">{{ condition }}</option>
                        </select>

                        <label v-show="item.category === 'Service'">Ilgums</label>
                        <input class="album_input" v-show="item.category === 'Service'" v-model.number="item.duration" name="price" type="number" step="0.01">

                        <label>Apraksts</label>
                        <input class="album_input" v-model="item.description" name="description" type="text">
                    </div>
                        
                    <div id="album_cover_side">
                        <label>Preces attēls</label>
                        <input name="item_picture" type="file" accept="image/*" @change="handleFileChange">
                    </div>
                </div>
                <input id="submit_btn" type="submit" value="Pārdot preci">
            </form>
    </main>

    <Footer />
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

main {
  width: fit-content;
  padding-top: 65px;
  padding-bottom: 65px;
  margin: 0 auto;
}

main h1 {
  text-align: center;
  margin-bottom: 25px;
}

#sell_item{
  display: flex;
  flex-direction: column;
}

#form_wrapper {
  display: flex;
  flex-direction: row;
  gap: 150px;
}

#input_side {
  width: 380px;
  display: flex;
  flex-direction: column;
}

#album_cover_side {
  display: flex;
  flex-direction: column;
}

label {
  line-height: 28px;
  letter-spacing: -0.5px;
  margin-left: 10px;
  margin-top: 6px;
  margin-bottom: 6px;
  color: #C3C3C3;
}

#submit_btn {
  width: 386px;
  min-height: 54px;
  background-color: #000000;
  color: #E4E4E4;
  font-size: 18px;
  font-weight: normal;
  line-height: 28px;
  letter-spacing: -0.5px;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  border-radius: 8px;
  border: none;
  margin-top: 50px;
  align-self: center;
}

.album_input {
  width: 380px;
  height: 50px;
  border-style: solid;
  border-color: #000000;
  border-radius: 8px;
  border-width: 1px;
  padding: 1px 2px;
}

#checkout_btn {
  width: 100%;
  height: 40px;
  background-color: #FFFFFF;
  color: #0A0A0A;
  border: solid rgba(0, 0, 0, .1) 1px;
  border-radius: 8px;
  text-align: center;
  vertical-align: middle;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  font-size:18px;
  line-height: 20px;
  letter-spacing: 0px;
  cursor: pointer;
}


@media (max-width:480px) {

#navwrapper {
  align-items: center;
}

body {
  width: 100%;
  margin: 0 auto;
  padding: 0;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  overflow-x: hidden;
}

nav {
  width: 100%;
}

#navbuttons, #rightbuttons {
  width: 0;
  height: 0;
  display: none;
}

#mobile_btns, #hamburger_menu {
  display: block;
}

#mobile_btns {
  display: flex;
  flex-direction: row;
  gap: 20px;
}

#logoutbtn {
  font-size: 19.53px;
  padding: 0;
}

#navbuttons_mobile {
  height: min-content;
}

#navbuttons_mobile ul {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 0;
}

#rightbuttons_mobile {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-top: 0px;
}

#rightbuttons_mobile ul {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 0;
  margin: 0;
}
#hamburger_icon {
  width: 24px;
  height: 24px;
  padding: 5px;
  border-style: solid;
  border: #ECECF0 solid 1px;
  border-radius: 8px;
  text-align: center;
  cursor: pointer;
}

#hamburger_menu {
  height: 100%;
  width: 0px;
  position: fixed;
  z-index: 1;
  top: 0;
  right: 0;
  background-color: #E4E4E4;
  overflow-x: hidden; 
  padding-top: 20px;
  padding-left: 20px;
  padding-right: 20px;
  transition: 0.5s;
  visibility: hidden;
  display: flex;
  flex-direction: column;
  gap: 50px;
}

#language_options_mobile {
  display: flex;
  flex-direction: row;
  gap: 10px;
}

#language_options_mobile ul {
  display: flex;
  flex-direction: row;
  gap: 10px;
  padding: 0;
}

#language_options_mobile p {
  margin: 0;
}

main {
  width: 90vw;
  display: flex;
  flex-direction: column;
  padding-top: 30px;
}

#form_wrapper {
  display: flex;
  flex-direction: column;
  gap: 30px;
}

#input_side {
  width: auto;
  align-items: center;
}

#input_side label {
  margin-left: 20px;
  align-self: baseline;
}

#input_side input {
  width: 82.333vw;
  height: 10.417vw;
}

#input_side select {
  width: 84vw;
  height: 11.5vw;
}

#album_cover_side {
  margin-left: 15px;
} 

#submit_btn {
  width: 84vw;
  min-height: 11.5vw;
  margin-top: 10.417vw;
  background-color: #000000;
  color: #E4E4E4;
  font-size: 18px;
  font-weight: normal;
  line-height: 28px;
  letter-spacing: -0.5px;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

}


</style>