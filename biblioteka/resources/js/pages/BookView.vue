<template>
  <v-app>
    <v-app-bar app flat height="80" class="top-nav-bar" fixed>
      <v-container class="d-flex align-center justify-space-between px-8">
        <v-btn @click="goToLibrary" variant="text" class="library-name-btn">
          <h1 class="library-name">MYLIBRARY</h1>
        </v-btn>
        
        <div></div>

        <div v-if="isLoggedIn && user" class="user-container">
          <v-menu offset-y>
            <template v-slot:activator="{ props }">
              <v-btn 
                color="#003D3A" 
                class="user-initial-btn"
                rounded
                v-bind="props"
              >
              <v-avatar size="40" color="#003D3A">
                <v-img
                  v-if="user?.foto"
                  :src="user.foto"
                  cover
                ></v-img>
                <span v-else class="user-initial">{{ userInitial }}</span>
              </v-avatar>

              </v-btn>
            </template>
            <v-list>
              <v-list-item>
                <v-list-item-content>
                  <v-list-item-title class="font-weight-bold">
                    {{ userName }}
                  </v-list-item-title>
                  <v-list-item-subtitle>
                    {{ userEmail }}
                  </v-list-item-subtitle>
                </v-list-item-content>
              </v-list-item>
              <v-divider></v-divider>
              <v-list-item @click="goToMyLibrary">
                <v-list-item-icon>
                  <v-icon>mdi-book-multiple</v-icon>
                </v-list-item-icon>
                <v-list-item-title>Mana bibliotēka</v-list-item-title>
              </v-list-item>
              <v-list-item @click="goToProfile">
                <v-list-item-icon>
                  <v-icon>mdi-account</v-icon>
                </v-list-item-icon>
                <v-list-item-title>Mans profils</v-list-item-title>
              </v-list-item>
              <v-divider></v-divider>
              <v-list-item @click="logout">
                <v-list-item-icon>
                  <v-icon>mdi-logout</v-icon>
                </v-list-item-icon>
                <v-list-item-title>Iziet</v-list-item-title>
              </v-list-item>
            </v-list>
          </v-menu>
        </div>
        <div v-else></div>
      </v-container>
    </v-app-bar>

    <v-main class="header-offset-main">
      <v-container fluid class="main-content pa-8">
        <div v-if="loading" class="text-center py-12">
          <v-progress-circular indeterminate color="#003D3A" size="64"></v-progress-circular>
          <p class="mt-4">Ielādē grāmatas informāciju...</p>
        </div>

        <div v-else-if="error" class="text-center py-12">
          <div class="error-container">
            <v-icon size="100" color="#ff6b6b" class="mb-4">mdi-alert-circle-outline</v-icon>
            <h3 class="error-title mb-3">Radās kļūda</h3>
            <p class="error-message mb-4">{{ errorMessage }}</p>
            <v-btn @click="goToLibrary" color="#003D3A" rounded>Atpakaļ uz bibliotēku</v-btn>
          </div>
        </div>

        <div v-else-if="book" class="book-detail-container">
          <v-row>
            <v-col cols="12" md="5" lg="4">
              <div class="book-cover-large">
                <v-img
                  :src="getBookCover(book)"
                  :alt="book.nosaukums || book.title"
                  cover
                  class="book-cover-image-large"
                  height="400"
                >
                  <template v-slot:placeholder>
                    <div class="d-flex align-center justify-center fill-height">
                      <v-icon size="64" color="#003D3A">mdi-book-open-variant</v-icon>
                    </div>
                  </template>
                </v-img>
              </div>
            </v-col>

            <v-col cols="12" md="7" lg="8">
              <div class="book-info-container">
                <h1 class="book-title-large">{{ book.nosaukums || book.title }}</h1>
                
                <h2 class="book-author-large">{{ book.autors || book.author }}</h2>

                <div class="book-meta">
                  <div class="meta-item" v-if="book.gads">
                    <v-icon color="#003D3A" class="mr-2">mdi-calendar</v-icon>
                    <span class="meta-text">Gads: {{ book.gads }}</span>
                  </div>
                  <div class="meta-item" v-if="book.lapu_skaits">
                    <v-icon color="#003D3A" class="mr-2">mdi-book-open-page-variant</v-icon>
                    <span class="meta-text">Lapu skaits: {{ book.lapu_skaits }}</span>
                  </div>
                  <div class="meta-item" v-if="book.faila_pdf">
                    <v-icon color="#003D3A" class="mr-2">mdi-file-pdf-box</v-icon>
                    <span class="meta-text">PDF fails: {{ book.faila_pdf.split('/').pop() }}</span>
                  </div>
                </div>

                <div v-if="isLoggedIn && book.in_library" class="book-library-status">
                  <v-alert
                    :type="getStatusAlertType(book.book_status)"
                    class="status-alert"
                    dense
                    outlined
                  >
                    <div class="d-flex align-center">
                      <v-icon left :color="getStatusIconColor(book.book_status)">
                        {{ getStatusIcon(book.book_status) }}
                      </v-icon>
                      <span>
                        <strong>Jūsu bibliotēkā:</strong> 
                        <span :class="'status-text-' + book.book_status">
                          {{ getStatusLabel(book.book_status) }}
                        </span>
                      </span>
                    </div>
                  </v-alert>
                </div>

                <div v-else-if="isLoggedIn && !book.in_library" class="book-library-status">
                  <v-alert
                    type="info"
                    class="status-alert not-in-library"
                    dense
                    outlined
                  >
                    <div class="d-flex align-center">
                      <v-icon left color="#003D3A">mdi-book-plus</v-icon>
                      <span>Šīs grāmatas nav jūsu bibliotēkā</span>
                    </div>
                  </v-alert>
                </div>

                <div class="book-description" v-if="book.apraksts">
                  <p class="description-text">{{ book.apraksts }}</p>
                </div>

                <div class="guest-info" v-if="!isLoggedIn">
                  <p class="guest-message">
                    Lai lejupielādētu grāmatu, pievienotu to bibliotēkai un rakstītu atsauksmes, vajag reģistrēties vai ienākt.
                  </p>
                </div>



                <div class="action-buttons">
                 <template v-if="!isLoggedIn">
                  <v-btn
                    color="#003D3A"
                    class="action-btn"
                    @click="goToRegister"
                    rounded
                    x-large
                    depressed
                  >
                    <span class="button-text-white">Ienākt</span>
                  </v-btn>
                 </template>

                 <template v-else>
                   
                    <div class="action-buttons-row">
                      <div class="action-alert-wrapper">
                      <v-btn
                        color="#003D3A"
                        class="action-btn"
                        @click="downloadBook"
                        rounded
                        x-large
                        depressed
                      >
                        <span class="button-text-white">Lejupielādēt</span>
                      </v-btn>
                       <v-alert
                          v-if="notifications.download.show"
                          :type="notifications.download.type"
                          class="mt-2 notification-alert"
                          dense
                          outlined
                        >
                          {{ notifications.download.message }}
                      </v-alert>
                    </div>
                    <div class="action-alert-wrapper">
                      <v-btn
                        color="#003D3A"
                        class="action-btn"
                        @click="addToLibrary"
                        :loading="addingToLibrary"
                        :disabled="addingToLibrary"
                        rounded
                        x-large
                        depressed
                      >
                        <span class="button-text-white">Pievienot bibliotēkai</span>
                      </v-btn>
                      <v-alert
                        v-if="notifications.add.show"
                        :type="notifications.add.type"
                        class="mt-2 notification-alert"
                        dense
                        outlined
                      >
                        {{ notifications.add.message }}
                      </v-alert>
                    </div>
                    <v-btn
                      color="info"
                      class="action-btn"
                      @click="$router.push(`/read/${book.isbn}`)"
                      rounded
                      x-large
                      depressed
                    >
                      <span class="button-text-white">Lasīt tiešsaistē</span>
                    </v-btn>
                    </div>
                 </template>
                </div>
              </div>
            </v-col>
          </v-row>

          <v-row class="mt-8">
            <v-col cols="12">
              <div class="reviews-section">
                <h2 class="reviews-title">Atsauksmes</h2>
                 <div v-if="(aiSummary || aiSummaryLoading) && !isAdmin" class="ai-summary-block mb-6 pa-4 rounded-lg" style="background-color: #f4f9f9; border-left: 4px solid #003D3A;">
                    <div class="d-flex align-center mb-2">
                      <v-icon color="#003D3A" class="mr-2">mdi-robot</v-icon>
                      <h3 class="text-subtitle-1 font-weight-bold" style="color: #003D3A; margin: 0;">AI Kopsavilkums par atsauksmēm</h3>
                    </div>
                    
                    
                    <div v-if="aiSummaryLoading" class="d-flex align-center">
                      <v-progress-circular indeterminate size="20" width="2" color="#003D3A" class="mr-2"></v-progress-circular>
                      <span class="text-caption text-grey">Ģenerē kopsavilkumu...</span>
                    </div>
                    
                   
                    <p v-else style="font-style: italic; color: #333; margin-bottom: 0; font-size: 0.95rem;">
                      {{ aiSummary }}
                    </p>
                  </div>
                
                  
                 

                  <div v-if="reviewsLoading" class="text-center py-4">
                    <v-progress-circular indeterminate color="#003D3A" size="40"></v-progress-circular>
                    <p class="mt-2">Ielādē atsauksmes...</p>
                  </div>

                 <div v-else-if="reviews.length > 0" class="reviews-list">
                    <CommentItem
                      v-for="review in reviews"
                      :key="review.Atsauksmes_ID"
                      :comment="review"
                      :level="0"
                      :reply-form="replyForm"
                      :submitting-reply="submittingReply"
                      :current-user-id="currentUserId"
                      :editing-comment-id="editingCommentId"
                      :submitting-edit="submittingEdit"
                      @reply="openReplyForm"
                      @submit-reply="submitReply"
                      @cancel-reply="replyForm = null"
                      @edit="openEditForm"
                      @submit-edit="submitEdit"
                      @cancel-edit="cancelEdit"
                      @delete-comment="deleteComment"
                      class="review-item"
                    />
                     
                </div>                
                <div v-else  class="reviews-card">
                  <div class="reviews-icon">
                    <v-icon size="48" color="#003D3A">mdi-chat-outline</v-icon>
                  </div>
                  <div class="reviews-text">
                    <p class="reviews-message">
                      Par grāmatu <strong>"{{ book.nosaukums || book.title }}"</strong> pašlaik publiski pieejamu atsauksmju nav.
                    </p>
                    <p class="reviews-message">
                      Informācija par lasītāju vērtējumiem vai recenzijām nav atrasta, tāpēc grāmata vēl nav plaši apspriesta.
                    </p>
                    <p class="reviews-author">
                      Autors — <strong>{{ book.autors || book.author }}</strong>.
                    </p>
                  </div>
                </div>
              </div>
            </v-col>
          </v-row>
        </div>
      
      </v-container>
    </v-main>
  </v-app>
</template>

<script>
import '../../css/book-view.css';
import CommentItem from '../components/CommentItem.vue';
import { ERROR_MESSAGES, getApiErrorMessage, getValidationMessages } from '../utils/errorMessages.js';
export default {
  components: {
    CommentItem
  },
  name: 'BookView',
  data() {
    return {
      book: null,
      loading: true,
      error: false,
      errorMessage: '',
      
      isLoggedIn: false,
      user: null,
      authLoading: false,

      addingToLibrary: false,

      notifications: {
       download: { show: false, message: '', type: 'success' },
       add: { show: false, message: '', type: 'success' }
      },

      reviews: [],
      reviewsLoading: true,

      replyForm: null,
      submittingReply: false,

      editingCommentId: null,
      submittingEdit: false,

      aiSummary: null,
      aiSummaryLoading: false
    };
  },
  computed: {
    currentUserId() {
      return this.user?.kodsID ?? null;
    },

    userName() {
      return this.user?.lietotaja_vards || '';
    },
    
    userEmail() {
      return this.user?.epasts || '';
    },
    
    userInitial() {
      if (this.userName) {
        return this.userName.charAt(0).toUpperCase();
      } else if (this.userEmail) {
        return this.userEmail.charAt(0).toUpperCase();
      }
      
      const savedUser = localStorage.getItem('user');
      if (savedUser) {
        try {
          const user = JSON.parse(savedUser);
          if (user.lietotaja_vards) {
            return user.lietotaja_vards.charAt(0).toUpperCase();
          } else if (user.epasts) {
            return user.epasts.charAt(0).toUpperCase();
          }
        } catch (e) {
          console.error('Error parsing saved user:', e);
        }
      }
      
      return 'U';
    },

    authToken() {
      return localStorage.getItem('auth_token');
    }
  },
  async mounted() {
    this.loadUserFromStorage();
    const isAuthenticated = await this.checkAuth();

    if (!isAuthenticated && localStorage.getItem('user')) {
     
      localStorage.removeItem('user');
      this.isLoggedIn = false;
      this.user = null;
    }

   

   

    await this.loadBookDetails();
    await this.loadBookReviews();

    await this.fetchAiSummary();
  },
  methods: {

    async loadBookReviews() {
      this.reviewsLoading = true; 
      try {
        const isbn = this.$route.params.isbn;
        
        
        const response = await fetch(`/api/books/${isbn}/reviews`);
        const data = await response.json();
        
        if (data.success && data.data) {
          this.reviews = data.data;
         
        } else {
          this.reviews = [];
        }
      } catch (error) {
        console.error('Kļūda ielādējot atsauksmes:', error);
        this.reviews = [];
      }finally {
       this.reviewsLoading = false;
      }
    },

    async fetchAiSummary() {
     
      
      this.aiSummaryLoading = true;
      try {
        const isbn = this.$route.params.isbn;
       
        const response = await fetch(`/api/books/${isbn}/reviews/summary`);

        if (response.status === 429) {
          this.aiSummary = "AI kopsavilkums šobrīd nav pieejams (dienas limits ir izsmelts). Lūdzu, mēģiniet vēlāk.";
          return;
        }
        const data = await response.json();
       
        
        if (data.summary) {
          this.aiSummary = data.summary;
        }
      } catch (error) {
        console.error('Kļūda ielādējot AI kopsavilkumu:', error);
      } finally {
        this.aiSummaryLoading = false;
      }
    },

    showNotification(type, message, isSuccess = true) {
      
      this.notifications[type] = {
        show: true,
        message: message,
        type: isSuccess ? 'success' : 'error'
      };
      
      
      setTimeout(() => {
        this.notifications[type].show = false;
      }, 3000);
    },
    
    loadUserFromStorage() {
      const savedUser = localStorage.getItem('user');
      if (savedUser) {
        try {
          const user = JSON.parse(savedUser);
          this.isLoggedIn = true;
          this.user = user;
         
        } catch (e) {
          console.error('Kļūda ielādējot lietotāju:', e);
        }
      }
    },

    async checkAuth() {
      if (this.authLoading) return;
      
      this.authLoading = true;
      
      
      const token = this.authToken;
      
      
      if (!token) {
       this.isLoggedIn = false;
       this.user = null;
       this.authLoading = false;
       return false;
      }
      
      try {
        const response = await fetch('/api/check-auth', {
          method: 'GET',
          headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + token
          }
        });
        
        const data = await response.json();
        ('Auth check atbilde:', data);
        
        if (data.authenticated && data.lietotajs) {
          this.isLoggedIn = true;
          this.user = data.lietotajs;
          localStorage.setItem('user', JSON.stringify(data.lietotajs));
          
          return true;
        } else {
        
         this.isLoggedIn = false;
         this.user = null;
         localStorage.removeItem('auth_token');
         localStorage.removeItem('user');
         return false;
        }
        
      } catch (error) {
        console.error('Auth check kļūda:', error);
        return false;
      } finally {
        this.authLoading = false;
      }
    },

    async logout() {
     

      const token = this.authToken;
      
      try {
       if (token) {  
        const response = await fetch('/api/izrakstīties', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + token
          }
         });
        }
        } catch (error) {
         console.error('Logout kļūda:', error);
        } finally {
         this.isLoggedIn = false;
         this.user = null;
         localStorage.removeItem('auth_token');
         localStorage.removeItem('user');
         
         this.$router.push('/library');
        }
    },

   
        
        
      

    async loadBookDetails() {
      this.loading = true;
      this.error = false;
      
      try {
        const isbn = this.$route.params.isbn;
        

        const token = this.authToken; 
       

        const headers = {
          'Accept': 'application/json',
          'Content-Type': 'application/json'
        };

        if (token) {
          headers['Authorization'] = 'Bearer ' + token;
        }
        
        const response = await fetch(`/api/books/${isbn}`, {
          method: 'GET',
          headers: headers
        });
        
        if (!response.ok) {
          throw new Error(`HTTP kļūda: ${response.status}`);
        }
        
        const data = await response.json();
       
        
        if (data.success && data.data) {
          this.book = data.data;
          
        } else {
          throw new Error('Grāmata nav atrasta');
        }
        
      } catch (error) {
        console.error('Kļūda:', error.message);
        this.error = true;
        this.errorMessage = ERROR_MESSAGES.loadBook;
      } finally {
        this.loading = false;
      }
    },

    getBookCover(book) {
      if (book.vaku_attels && book.vaku_attels.trim() !== '') {
        const imagePath = book.vaku_attels;
        
        if (imagePath.startsWith('http')) {
          return imagePath;
        } else {
          const cleanPath = imagePath.replace(/^\/+/, '');
          return `/${cleanPath}`;
        }
      }
      
      return 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=400&h=600&fit=crop';
    },

    async downloadBook() {
      if (this.book.faila_pdf) {
        const bookTitle = this.book.nosaukums || this.book.title || 'gramata';
        const pdfPath = this.book.faila_pdf;
        const pdfFileName = pdfPath.split('/').pop() || 'book.pdf';
        const authToken = localStorage.getItem('auth_token');
        
        ('Lejupielādē failu:', pdfPath);
        ('Faila nosaukums:', pdfFileName);

        const trackResponse = await fetch(`/api/admin/books/${this.book.isbn}/download`, {
        method: 'POST',
        headers: {
          'Authorization': 'Bearer ' + authToken,
          'Content-Type': 'application/json'
        }
        });
        
        const fileUrl = pdfPath.startsWith('http') ? pdfPath : `/${pdfPath}`;

        const response = await fetch(fileUrl);
        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const trackData = await trackResponse.json();
        ('Download tracked:', trackData);

        if (this.loadStats) {
         await this.loadStats();
        }
        
        const link = document.createElement('a');
        link.href = url;
        link.download = `${bookTitle}.pdf`; 
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        this.showNotification('download', 'Lejupielāde sākta!', true);
      } else {
        this.showNotification('download', ERROR_MESSAGES.noPdf, false);
      }
    },

    

    async addToLibrary() {
      
     
      
      const token = this.authToken;
      
      
      if (!token) {
        this.showNotification('add', ERROR_MESSAGES.sessionExpired, false);
        this.goToLogin();
        return;
      }

      if (!this.book?.isbn) {
        this.showNotification('add', ERROR_MESSAGES.invalidData, false);
        return;
      }

      this.addingToLibrary = true;
      
      try {
        const requestBody = {
          isbn: this.book.isbn,
          statuss: 'vel nelasiju'
        };
        
        
        
        const response = await fetch('/api/user/books/add', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + token
          },
          body: JSON.stringify(requestBody) 
        });

        
        const responseText = await response.text();
       
        
        let data;
        try {
          data = JSON.parse(responseText);
          
        } catch (e) {
          console.error('Kļuda no parsinga:', e);
          this.showNotification('add', ERROR_MESSAGES.notJson, false);
          return;
        }

        if (response.status === 401) {
         
          this.isLoggedIn = false;
          this.user = null;
          localStorage.removeItem('auth_token');
          localStorage.removeItem('user');
          this.showNotification('add', ERROR_MESSAGES.sessionExpired, false);
          this.goToLogin();
          return;
        }

        if (response.status === 422) {
          
          
          this.showNotification('add', getValidationMessages(data?.errors).join(' ') || getApiErrorMessage(data, ERROR_MESSAGES.validation), false);
          return;
        }

        if (response.status === 500) {
          
          this.showNotification('add', ERROR_MESSAGES.server, false);
          return;
        }

        if (data?.success) {
          
            
          this.book.in_library = true;
          this.book.book_status = 'vel nelasiju';
            
          this.showNotification('add', 'Grāmata pievienota jūsu bibliotēkai!', true);
          
          
       

        } else {
          this.showNotification('add', getApiErrorMessage(data, ERROR_MESSAGES.addToLibrary), false);
        }
        
      } catch (error) {
        console.error(' Kļūda:', error);
        this.showNotification('add', ERROR_MESSAGES.network, false);
      } finally {
        this.addingToLibrary = false;
      }

    },

    getStatusLabel(status) {
      const labels = {
        'lasu': 'Lasu',
        'izlasiju': 'Izlāsīju',
        'vel nelasiju': 'Vēl nelasīju'
      };
      return labels[status] || status;
    },

    getStatusIcon(status) {
      const icons = {
        'lasu': 'mdi-book-open-page-variant',
        'izlasiju': 'mdi-book-check',
        'vel nelasiju': 'mdi-book-plus'
      };
      return icons[status] || 'mdi-book';
    },

    getStatusIconColor(status) {
      const colors = {
        'lasu': 'info',
        'izlasiju': 'success',
        'vel nelasiju': 'warning'
      };
      return colors[status] || '#003D3A';
    },

    getStatusAlertType(status) {
      const types = {
        'lasu': 'info',
        'izlasiju': 'success',
        'vel nelasiju': 'warning'
      };
      return types[status] || 'info';
    },

    openReplyForm(reviewId) {
      if (!this.isLoggedIn) {
        this.goToLogin();
        return;
      }
      this.replyForm = reviewId;
      this.replyText = '';
    },

    async submitReply(parentId, text) {
        if (!text || text.trim() === '') {
            this.showNotification('add', ERROR_MESSAGES.replyRequired, false);
            return;
        }

        this.submittingReply = true;

        try {
            const response = await fetch('/api/reviews', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': 'Bearer ' + this.authToken
                },
                body: JSON.stringify({
                    gramatas_id: this.book.isbn,
                    vertejums: null,
                    komentars:  text,  
                    vecakais_komentars: parentId
                })
            });

            const data = await response.json();

            if (data.success) {
                this.showNotification('add', 'Atbilde pievienota!', true);
                this.replyForm = null;
                await this.loadBookReviews();
            } else {
                this.showNotification('add', getApiErrorMessage(data, ERROR_MESSAGES.addReply), false);
            }
        } catch (error) {
            console.error('Error submitting reply:', error);
            this.showNotification('add', ERROR_MESSAGES.network, false);
        } finally {
            this.submittingReply = false;
        }
    },
  
   
    
    openEditForm(reviewId) {
      this.replyForm = null;
      this.editingCommentId = reviewId;
    },

    cancelEdit() {
      this.editingCommentId = null;
    },

    async submitEdit({ id, text, rating }) {
      if (!text || text.trim() === '') {
        this.showNotification('add', ERROR_MESSAGES.commentRequired, false);
        return;
      }

      this.submittingEdit = true;

      try {
        const response = await fetch(`/api/reviews/${id}`, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + this.authToken
          },
          body: JSON.stringify({
            komentars: text,
            vertejums: rating
          })
        });

        const data = await response.json();

        if (data.success) {
          this.showNotification('add', data.message || 'Komentārs atjaunināts!', true);
          this.editingCommentId = null;
          await this.loadBookReviews();
        } else {
          this.showNotification('add', getApiErrorMessage(data, ERROR_MESSAGES.editReview), false);
        }
      } catch (error) {
        console.error('Error updating comment:', error);
        this.showNotification('add', ERROR_MESSAGES.network, false);
      } finally {
        this.submittingEdit = false;
      }
    },

    countReplies(comment) {
      if (!comment.atbildes) return 0;
      return comment.atbildes.reduce((total, reply) => total + 1 + this.countReplies(reply), 0);
    },

    async deleteComment(comment) {
      const repliesCount = this.countReplies(comment);
      const question = repliesCount > 0
        ? `Vai tiešām dzēst šo komentāru? Kopā ar to tiks dzēstas arī ${repliesCount} atbildes.`
        : 'Vai tiešām dzēst šo komentāru?';

      if (!window.confirm(question)) return;

      try {
        const response = await fetch(`/api/reviews/${comment.Atsauksmes_ID}`, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + this.authToken
          }
        });

        const data = await response.json();

        if (data.success) {
          this.showNotification('add', data.message || 'Komentārs dzēsts!', true);
          await this.loadBookReviews();
        } else {
          this.showNotification('add', getApiErrorMessage(data, ERROR_MESSAGES.deleteReview), false);
        }
      } catch (error) {
        console.error('Error deleting comment:', error);
        this.showNotification('add', ERROR_MESSAGES.network, false);
      }
    },

    goToLibrary() {
      this.$router.push('/library');
    },

    goToMyLibrary() {
      this.$router.push({
       path: '/library',
       query: { tab: 'my-library' }
      });
    },

    goToLogin() {  
      this.$router.push('/login');
    },


    goToRegister() {
      this.$router.push('/login');
    },

    getUserInitial(name) {
      if (!name) return 'U';
      return name.charAt(0).toUpperCase();
    },

    formatDate(dateString) {
      if (!dateString) return '';
      const options = { year: 'numeric', month: 'long', day: 'numeric' };
      return new Date(dateString).toLocaleDateString('lv-LV', options);
    },

    goToReviewPage() {
      this.$router.push({
        path: `/review/${this.book.isbn}`,
        query: {
          title: this.book.nosaukums,
          author: this.book.autors,
          cover: this.book.vaku_attels
        }
      });
    },

    goToProfile() {
      this.$router.push('/profile');
    }
  }
}
</script>

