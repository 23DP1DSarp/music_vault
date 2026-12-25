<script setup lang="ts">
import Navbar from '@/components/en/Navbar.vue';
import ShoppingMenu from '@/components/en/ShoppingMenu.vue';
import Footer from '@/components/en/Footer.vue';
import axiosInstance from '@/axios';
import {ref} from 'vue';
import { useRoute } from 'vue-router';
import { useRouter } from 'vue-router';
import { AdvancedImage } from '@cloudinary/vue';
import { Cloudinary, CloudinaryImage } from '@cloudinary/url-gen';

const route = useRoute();

const router = useRouter();

const albumId = route.params.id;

const loading = ref(true);

const user = ref({
    username: '',
    email: '',
});

const album = ref({
    id: '',
    title: '',
    author: '',
    release_date: '',
    genre: '',
    country: '',
    label: '',
    format: '',
    cover: '',
    new_cover: null as File | null,
    notes: ''
});

interface Track {
  id: string;
  position: string;
  song_title: string;
  artist: string;
  duration: string;
  deleted: boolean;
}

const tracks = ref<Track[]>([]);

interface Country {
  id: number;
  country_name: string;
}

interface Genre {
  id: number;
  genre_title: string;
}

const countries = ref<Country[]>([]);

const genres = ref<Genre[]>([]);

const isLoggedIn = ref(false);

const imageFromCloud = new Cloudinary({
  cloud: {
    cloudName: 'gwfx5j43'
  }
});

let previewurl: string;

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

const getCountries = async () => {
    try {
      const response = await axiosInstance.get('/getcountries');
      countries.value = response.data;
      console.log(countries.value);
    } catch (error) {
      console.error(error);
    }
};

const getGenres = async () => {
    try {
      const response = await axiosInstance.get('/getgenres');
      genres.value = response.data;
      console.log(genres.value);
    } catch (error) {
      console.error(error);
    }
};

const getAlbumWithTracks = async () => {
  try {
    const response = await axiosInstance.get(`/album_info/${albumId}`);
    album.value = response.data[0];
    tracks.value = response.data[1];
    tracks.value.forEach(track => {
      track.deleted = false;
    });
    console.log(response.data);
  } catch (error) {
    console.error(error);
  }
};

const deleteFromTracks = async (index: number) => {
  if (tracks.value[index]) {
    tracks.value[index].deleted = true;
    console.log(index);
  }
}

const keepInTracks = async (index: number) => {
  if (tracks.value[index]) {
    tracks.value[index].deleted = false;
  }
}


const handleFileChange = (event: Event) => {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0];
  console.log('Selected file:', file);
  if (file) {
    album.value.new_cover = file;
  }
  if (album.value.new_cover != null) {
    previewurl = URL.createObjectURL(album.value.new_cover);
  }
};

const submitForm = async () => {
  const formData = new FormData()

  Object.entries(album.value).forEach(([key, value]) => {
    if (value !== null) {
      formData.append(key, value as any)
    }
  });

  tracks.value.forEach((track, index) => {
    if (track.position !== '' && track.artist !== '' && track.song_title !== '' && track.duration !== '') {
        formData.append(`tracks[${index}][id]`, track.id)
        formData.append(`tracks[${index}][position]`, track.position)
        formData.append(`tracks[${index}][artist]`, track.artist)
        formData.append(`tracks[${index}][song_title]`, track.song_title)
        formData.append(`tracks[${index}][duration]`, track.duration)
        formData.append(`tracks[${index}][deleted]`, track.deleted.toString())
    }
  });

  try {
    console.log('Submitting form with data:', {
      album: album.value,
      tracks: tracks.value
    });
    const response = await axiosInstance.put(`/edit_album_with_tracks/${albumId}`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    });
    console.log(response.data);
    if (response.status === 200) {
        router.push(`/albuminfo/${albumId}`);
    }
    } catch (error) {
    console.error(error);
    }
}


getUser();
getCountries();
getGenres();
getAlbumWithTracks();
</script> 


<template>
    <body>
    <Navbar />

    <main>
        <ShoppingMenu />
        <form @submit.prevent="submitForm()" method="PUT" enctype="multipart/form-data">
        <div id="album_section">
            <div id="album_info">
              <div id="album_cover_edit">
                <AdvancedImage id="album_cover" v-show="album.cover && album.new_cover == null" :cldImg="imageFromCloud.image(album.cover)" :alt="album.title"/>
                <img id="new_cover" v-if="album.new_cover" :src="previewurl">
                <input name="cover" type="file" accept="image/*" @change="handleFileChange">
              </div>
                <div id="album_text_info">
                    <input type="text" class="album_text_info_input" v-model="album.title"> - <input type="text" class="album_text_info_input" v-model="album.author"><br>
                    <textarea v-model="album.notes"></textarea>
                </div>
            </div>

            <h1>Tracklist</h1>
            <div id="tracklist">
                <div id="track_position_col">
                    <h4 id="track_position_title">№</h4>
                    <input type="number" class="track_nr" v-for="track in tracks" :key="track.position" v-model="track.position">
                </div>

                <div id="track_title_col">
                    <h4 id="track_title">Title</h4>
                    <input type="text" class="track_title" v-for="track in tracks" :key="track.position" v-model="track.song_title">
                </div>

                <div id="track_artist_col">
                    <h4 id="artist_title">Artist</h4>
                    <input type="text" class="track_artist" v-for="track in tracks" :key="track.position" v-model="track.artist">
                </div>

                <div id="track_duration_col">
                    <h4 id="duration_title">Duration</h4>
                    <input type="text" class="track_duration" v-for="track in tracks" :key="track.position" v-model="track.duration">
                </div>
                
                <div id="track_delete_col">
                  <h4 id="delete_title">Delete</h4>
                  <div v-for="(track, index) in tracks" :key="track.position">
                    <p class="track_delete" v-show="track.deleted == false" @click="deleteFromTracks(index)">Delete</p>
                    <p class="track_delete" v-show="track.deleted == true"  @click="keepInTracks(index)">Keep</p>
                  </div>
                </div>
            </div>
        </div>

            <div id="album_data">
                <h1>Album data</h1>
                <div>
                  Author: <input type="text" id="author" v-model="album.author">
                </div>
                <div>
                  Release date: <input type="date" id="release_date" v-model="album.release_date">
                </div>
                <div>
                  Country: <select id="country" name="country" v-model="album.country">
                        <option value="">Select your country</option>
                        <option v-for="country in countries" :key="country.id" :value="album.country">{{ country.country_name }}</option>
                  </select>
                </div>
                <div>
                Genre: <select class="genre" name="genre" v-model="album.genre">
                          <option value="" disabled>Select genre</option>
                          <option v-for="genre in genres" :key="genre.id" :value="album.genre">{{ genre.genre_title }}</option>
                        </select>
                </div>
                <div>
                  Label: <input type="text" id="label" v-model="album.label">
                </div>
                <div>
                Format: <input type="text" id="format" v-model="album.format">
                </div>

                <div id="hr_div">
                  <hr>
                </div>

                <div id="button_sec">
                    <input type="submit" id="add_to_cart_btn" value="Save changes">
                </div>
            </div>

            </form>

    </main>

    <Footer />
</body>
</template>

<style scoped>
@font-face {
  font-family: Segoe UI Symbol;
  src: url('../assets/fonts/Segoe-UI-Symbol.ttf');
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
  width: 80vw;
  margin: 0 auto;
  display: flex;
  flex-direction: row;
  gap: 150px;
  padding-bottom: 50px;
}

form {
  width: 80vw;
  margin: 0 auto;
  display: flex;
  flex-direction: row;
  gap: 150px;
  padding-bottom: 50px;
}

#album_cover_edit {
  width: min-content;
}

#album_section {
    width: 70%;
    display: flex;
    flex-direction: column;
    margin-top: 50px;
}

#album_info {
    width: 100%;
    display: flex;
    flex-direction: row;
    gap: 30px;
    margin-bottom: 60px;
}

#album_text_info {
  width: 100%;
}

.album_text_info_input {
  width: fit-content;
  height: 50px;
  border-style: solid;
  border-color: #000000;
  border-radius: 8px;
  border-width: 1px;
  padding: 1px 2px;
  margin-top: 21.440px;
  margin-bottom: 21.440px;
}

#album_text_info textarea {
  width: 100%;
  height: 139px;
  margin-top: 10px;
  border-style: solid;
  border-color: #000000;
  border-radius: 8px;
  border-width: 1px;
  padding: 1px 0px;
}

#album_cover, #new_cover {
  width: 250px;
  height: 250px;
  border-radius: 16px;
}

#tracklist  {
  background-color: #ECECF0;
  border-radius: 10px;
  display: flex;
  flex-direction: row;
  justify-content: space-between;
  align-items: center;
  padding-left: 35px;
  padding-right: 35px;
  padding-bottom: 35px;
}

#tracklist input {
  margin-bottom: 10px;
}

#tracklist h4 {
  padding-bottom: 20px;
}

#tracklist p {
  padding-bottom: 15px;
}

.track_nr, .track_title, .track_artist, .track_duration {
  width: fit-content;
  height: 40px;
  border-style: solid;
  border-color: #000000;
  border-radius: 8px;
  border-width: 1px;
  padding: 1px 2px;
}

#track_delete_col {
  height: auto;
  display: flex;
  flex-direction: column;
  gap: 10px;
  align-items:  center;
}

#delete_title {
  margin-bottom: 0px;
  visibility: hidden;
}

.track_delete {
  width: auto;
  height: 44px;
  border-radius: 8px;
  border-width: 1px;
  padding: 1px 2px;
  margin: 0px;
  padding: 0px !important;
  align-content: center;
  text-align: center;
  cursor: pointer;
  user-select: none;
}

.duration {
  text-align: right;
}

#album_data {
    height: fit-content;
    display: flex;
    flex-direction: column;
    width: 350px;
    margin-top: 50px;
    background-color: #ECECF0;
    border-radius: 10px;
    padding-left: 30px;
    padding-right: 30px;
    padding-bottom: 21.440px;
}

#album_data input, select {
  width: fit-content;
  height: 20px;
  border-style: solid;
  border-color: #000000;
  border-radius: 8px;
  border-width: 1px;
  padding: 1px 2px;
  margin-top: 16px;
  margin-bottom: 16px;
}

#album_data div {
  padding-bottom: 10px;
}

#album_data h1 {
  padding-bottom: 20px;
}

#album_data p {
  padding-bottom: 10px;
}

#button_sec {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

#hr_div {
  padding-bottom: 0px !important;
  margin-top: 8px;
  margin-bottom: 20px;
}

#add_to_cart_btn {
  min-width: 100%;
  min-height: 40px;
  background-color: #030213;
  color: #FFFFFF;
  border-style: none;
  border-radius: 8px;
  text-align: center;
  vertical-align: middle;
  font-family: Segoe UI Symbol, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  font-size:18px;
  line-height: 20px;
  letter-spacing: 0px;
  margin-top: 0px !important;
  margin-bottom: 0px !important;
  cursor: pointer;
}

#add_to_collection_btn {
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

</style>