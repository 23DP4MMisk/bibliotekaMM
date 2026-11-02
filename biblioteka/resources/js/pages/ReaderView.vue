<template>
  <v-container fluid class="pa-4">
    
    <v-row class="mb-4 align-center">
      <v-btn icon color="#003D3A" @click="finishReading" class="mr-3">
        <v-icon>mdi-arrow-left</v-icon>
      </v-btn>
      <h2 class="text-h5 font-weight-bold" style="color: #003D3A;">{{ bookTitle }}</h2>
      
      <v-spacer></v-spacer>
      
      
      <div class="d-flex align-center">
        <span class="mr-4 text-grey-darken-1 font-weight-bold">
          <v-icon small color="#003D3A" class="mr-1">mdi-clock-outline</v-icon> 
          Pavadīts: {{ formattedTime }}
        </span>
        
        
        <v-chip v-if="isAlreadyCompleted" color="success" text-color="white">
          <v-icon left small>mdi-check-all</v-icon> Jau izlasīta
        </v-chip>
        <v-btn v-else color="success" @click="markAsCompleted" :loading="saving">
          <v-icon left>mdi-check-circle</v-icon> Atzīmēt kā izlasītu
        </v-btn>
      </div>
    </v-row>

    
    <v-card class="pdf-container" elevation="4" style="background: #525659; min-height: 80vh;">
      
      <div v-if="errorMsg" class="text-center py-12 text-white d-flex flex-column align-center justify-center" style="width: 100%;">
        <v-icon size="64" color="error" class="mb-4">mdi-file-alert-outline</v-icon>
        <h3>Neizdevās ielādēt PDF failu</h3>
        <p>{{ errorMsg }}</p>
      </div>

      <iframe
        v-else-if="pdfUrl"
        :src="pdfUrl"
        width="100%"
        height="100%"
        style="min-height: 80vh; border: none;"
      ></iframe>
      
      <div v-else class="text-center py-12 text-white d-flex flex-column align-center justify-center" style="width: 100%;">
        <v-progress-circular indeterminate color="white" size="64"></v-progress-circular>
        <p class="mt-4">Ielādē PDF...</p>
      </div>

    </v-card>

    
    <v-snackbar v-model="snackbar.show" :color="snackbar.color" timeout="4000" location="top">
      {{ snackbar.text }}
      <template v-slot:actions>
        <v-btn color="white" variant="text" @click="snackbar.show = false">Aizvērt</v-btn>
      </template>
    </v-snackbar>
  </v-container>
</template>

<script>
export default {
  name: "ReaderView",
  data() {
    return {
      pdfUrl: null,
      bookTitle: "Ielādē...",
      bookIsbn: null,
      
      
      totalTimeSpent: 0,     
      sessionTimeSpent: 0,   
      
      saveTimer: null,
      errorMsg: null,
      saving: false,
      totalBookPages: 0,
      requiredTimeForHalf: 0,
      isAlreadyCompleted: false,
      
      
      snackbar: {
        show: false,
        text: '',
        color: 'success'
      }
    };
  },
  computed: {
    
    formattedTime() {
      const h = Math.floor(this.totalTimeSpent / 3600);
      const m = Math.floor((this.totalTimeSpent % 3600) / 60);
      
      if (h > 0) return `${h} st. ${m} min.`;
      return `${m} min.`;
    }
  },
  async mounted() {
    this.bookIsbn = this.$route.params.isbn;
    
    
    await this.loadBookData();
    
    
    await this.fetchExistingProgress();
    
    
    this.saveTimer = setInterval(() => {
      this.totalTimeSpent++;
      this.sessionTimeSpent++;
      
      
      if (this.sessionTimeSpent >= 60) {
        this.saveProgressToServer();
      }
    }, 1000);
  },
  beforeUnmount() {
    clearInterval(this.saveTimer);
    this.saveProgressToServer(); 
  },
  methods: {
    showSnackbar(text, color = 'success') {
      this.snackbar = { show: true, text, color };
    },

    async loadBookData() {
      try {
        const response = await fetch(`/api/books/${this.bookIsbn}`);
        const data = await response.json();
        
        if (data.success) {
          this.bookTitle = data.data.nosaukums;
          this.totalBookPages = parseInt(data.data.lapu_skaits) || 100;
          
          
          let secondsPerPage = 45; 
          if (data.data.nodala_id === 1) secondsPerPage = 60;
          if (data.data.nodala_id === 2) secondsPerPage = 30;
          
          
          this.requiredTimeForHalf = Math.round((this.totalBookPages / 2) * secondsPerPage);

          let pdfPath = data.data.faila_pdf || '';
          let fileName = pdfPath.split('/').pop();
          
          if (fileName) {
             const cloudflareBase = 'https://pub-6f170bacdf6a417ca301be11f05629c4.r2.dev';
             this.pdfUrl = `${cloudflareBase}/${fileName}`;
          } else {
             this.errorMsg = "PDF faila nosaukums nav norādīts datubāzē.";
          }
        }
      } catch (error) {
        this.errorMsg = "Servera kļūda ielādējot grāmatu.";
      }
    },

    async fetchExistingProgress() {
      try {
        const token = localStorage.getItem('auth_token');
        const response = await fetch(`/api/reading-progress/${this.bookIsbn}`, {
          headers: { 'Authorization': 'Bearer ' + token }
        });
        const data = await response.json();
        
        if (data.success && data.data) {
          
          this.totalTimeSpent = data.data.time_spent_seconds;
          this.isAlreadyCompleted = data.data.is_completed;
        }
      } catch (error) {
        console.error("Neizdevās ielādēt progresu:", error);
      }
    },

    async saveProgressToServer() {
      if (this.sessionTimeSpent < 5) return; 
      
      try {
        const token = localStorage.getItem('auth_token');
        await fetch('/api/reading-progress', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token },
          body: JSON.stringify({
            book_isbn: this.bookIsbn,
            current_page: 1, 
            total_pages: this.totalBookPages,
            time_spent_seconds: this.sessionTimeSpent, 
            is_completed: false 
          })
        });
        this.sessionTimeSpent = 0; 
      } catch (error) {
        console.error("Kļūda saglabājot progresu:", error);
      }
    },

    async markAsCompleted() {
      
      if (this.totalTimeSpent < this.requiredTimeForHalf) {
        const remainingSeconds = this.requiredTimeForHalf - this.totalTimeSpent;
        
       
        const hours = Math.floor(remainingSeconds / 3600);
        const minutes = Math.ceil((remainingSeconds % 3600) / 60);
        
        let timeString = '';
        if (hours > 0) {
          timeString = `${hours} st. ${minutes} min.`;
        } else {
          timeString = `${minutes} min.`;
        }
        
        this.showSnackbar(`Lai atzīmētu grāmatu kā izlasītu, jums tā jālasa vēl vismaz ${timeString}`, 'warning');
        return; 
      }

      this.saving = true;
      try {
        const token = localStorage.getItem('auth_token');
        await fetch('/api/reading-progress', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token },
          body: JSON.stringify({
            book_isbn: this.bookIsbn,
            current_page: 1,
            total_pages: this.totalBookPages,
            time_spent_seconds: this.sessionTimeSpent,
            is_completed: true 
          })
        });
        
        this.sessionTimeSpent = 0;
        this.isAlreadyCompleted = true;
        
        this.showSnackbar("Paldies! Grāmata atzīmēta kā izlasīta.", "success");
        
        
        setTimeout(() => {
          this.$router.push('/library');
        }, 2000);

      } catch (error) {
        console.error(error);
        this.showSnackbar("Kļūda saglabājot datus.", "error");
      } finally {
        this.saving = false;
      }
    },

    finishReading() {
      this.saveProgressToServer();
      this.$router.back();
    }
  }
};
</script>

<style scoped>
.pdf-container {
  overflow-y: auto;
  padding: 20px;
  position: relative;
}
</style>