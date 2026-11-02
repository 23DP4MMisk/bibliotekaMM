<template>
  <v-container fluid class="pa-8">
    
    <div class="d-flex justify-space-between align-center mb-6">
      <div class="d-flex align-center">
        <v-btn icon color="#003D3A" @click="$router.push('/admin')" class="mr-3">
          <v-icon>mdi-arrow-left</v-icon>
        </v-btn>
        <h1 class="text-h4 font-weight-bold" style="color: #003D3A;">Analītika un Grafiki</h1>
      </div>
      
      <v-btn color="#003D3A" @click="fetchData" :loading="loading" rounded>
        <v-icon left>mdi-refresh</v-icon> Atjaunināt
      </v-btn>
    </div>

    
    <v-alert v-if="errorMsg" type="error" class="mb-6">{{ errorMsg }}</v-alert>

    
    <v-row v-if="!loading">
            
      <v-col cols="12" class="mb-2">
        <v-card 
          elevation="0" 
          class="pa-4 rounded-xl d-flex align-center" 
          style="background: linear-gradient(135deg, #003D3A 0%, #00665f 100%); color: white;"
        >
          <v-icon size="64" color="white" class="mr-6 opacity-80">mdi-chart-donut</v-icon>
          <div>
            <div class="text-h3 font-weight-bold">{{ conversionRate }}%</div>
            <div class="text-subtitle-1 mt-1">Konversijas rādītājs</div>
            <div class="text-caption mt-1 opacity-80">
              Cik procenti no visiem skatījumiem pārvēršas lejupielādēs
            </div>
          </div>
        </v-card>
      </v-col>
      
      <v-col cols="12" md="8">
        <v-card elevation="2" class="pa-4 rounded-xl h-100">
           <div class="d-flex justify-space-between align-center mb-4">
   
            <v-card-title class="text-subtitle-1 font-weight-bold pa-0">
              Lejupielādes (Pēdējās {{ selectedPeriod }} dienas)
            </v-card-title>
            
            
            <v-select
              v-model="selectedPeriod"
              :items="periodOptions"
              item-title="title"
              item-value="value"
              density="compact"
              variant="outlined"
              hide-details
              style="max-width: 200px;"
              @update:model-value="fetchData"
            ></v-select>
          </div>

          <apexchart 
            v-if="downloadSeries.length > 0 && downloadSeries[0].data.length > 0"
            type="area" 
            height="350" 
            :options="downloadOptions" 
            :series="downloadSeries"
          ></apexchart>
          
          <div v-else class="d-flex flex-column align-center justify-center" style="height: 350px;">
            <v-icon size="64" color="grey-lighten-1">mdi-download-off</v-icon>
            <p class="mt-4 text-grey">Nav datu par lejupielādēm šajā periodā.</p>
          </div>
        </v-card>
      </v-col>

      
      <v-col cols="12" md="4">
        <v-card elevation="2" class="pa-4 rounded-xl h-100">
          <v-card-title class="text-subtitle-1 font-weight-bold">Populārākie žanri</v-card-title>
          <apexchart 
            type="donut" 
            height="350" 
            :options="genreOptions" 
            :series="genreSeries"
          ></apexchart>
        </v-card>
      </v-col>

      
      <v-col cols="12">
        <v-card elevation="2" class="pa-4 rounded-xl mt-4">
          <v-card-title class="text-subtitle-1 font-weight-bold">Jaunu lietotāju reģistrācija</v-card-title>
          <apexchart 
            type="bar" 
            height="300" 
            :options="userOptions" 
            :series="userSeries"
          ></apexchart>
        </v-card>
      </v-col>

      <v-col cols="12" class="mt-8">
        <h2 class="text-h5 font-weight-bold mb-2" style="color: #003D3A;">Padziļinātā produktu analītika</h2>
        <v-divider class="mb-4"></v-divider>
      </v-col>

            
      <v-col cols="12" lg="7">
        <v-card elevation="2" class="pa-6 rounded-xl h-100">
          <v-card-title class="text-h6 font-weight-bold pa-0 mb-4 d-flex align-center">
            <v-icon color="#c62828" class="mr-2">mdi-book-alert</v-icon>
            Lasīšanas dziļums
          </v-card-title>
          
          <v-table class="custom-table">
            <thead>
              <tr>
                <th class="text-left font-weight-bold text-subtitle-2 py-3">Grāmata</th>
                <th class="text-center font-weight-bold text-subtitle-2 py-3">Sāka</th>
                <th class="text-center font-weight-bold text-subtitle-2 py-3">Pabeidza</th>
                <th class="text-center font-weight-bold text-subtitle-2 py-3">Pabeigšana</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="book in completionStats" :key="book.nosaukums">
                <td class="font-weight-medium py-3" style="max-width: 250px; white-space: normal;">
                  {{ book.nosaukums }}
                </td>
                <td class="text-center py-3 text-grey-darken-1">{{ book.total_started }}</td>
                <td class="text-center py-3 text-grey-darken-1">{{ book.total_completed }}</td>
                <td class="text-center py-3">
                  <v-chip 
                    :color="book.completion_rate < 30 ? 'error' : (book.completion_rate < 70 ? 'warning' : 'success')" 
                    text-color="white" 
                    size="small"
                    class="font-weight-bold px-3"
                  >
                    {{ book.completion_rate }}%
                  </v-chip>
                </td>
              </tr>
            </tbody>
          </v-table>
          
          <div v-if="completionStats.length === 0" class="text-center text-grey py-8">
            <v-icon size="48" color="grey-lighten-1" class="mb-2">mdi-chart-bell-curve</v-icon>
            <p class="text-body-2">Nav datu par lasīšanas progresu.</p>
          </div>
        </v-card>
      </v-col>

      
      <v-col cols="12" lg="5">
        <v-card elevation="2" class="pa-6 rounded-xl h-100">
          <v-card-title class="text-h6 font-weight-bold pa-0 mb-4 d-flex align-center">
            <v-icon color="#003D3A" class="mr-2">mdi-trophy</v-icon>
            Top 5 aktīvākie lasītāji
          </v-card-title>
          
          <div v-for="(user, index) in topUsers" :key="user.epasts" 
               class="d-flex align-center mb-3 pa-3 rounded-lg" 
               style="background-color: #f8f9fa; border: 1px solid #e0e0e0;">
            
            
            <div class="mr-4 text-center" style="min-width: 30px;">
              <v-icon v-if="index === 0" color="#FFD700" size="32">mdi-trophy</v-icon>
              <v-icon v-else-if="index === 1" color="#C0C0C0" size="32">mdi-medal</v-icon>
              <v-icon v-else-if="index === 2" color="#CD7F32" size="32">mdi-medal</v-icon>
              <span v-else class="text-h5 font-weight-bold text-grey">{{ index + 1 }}</span>
            </div>

            
            <v-avatar size="48" color="#003D3A" class="mr-4">
              <v-img v-if="user.foto" :src="user.foto" cover></v-img>
              <span v-else class="text-white font-weight-bold text-h5">
                {{ user.lietotaja_vards ? user.lietotaja_vards.charAt(0).toUpperCase() : 'U' }}
              </span>
            </v-avatar>

            
            <div class="flex-grow-1 overflow-hidden">
              <div class="font-weight-bold text-body-1 text-truncate" style="color: #003D3A;">
                {{ user.lietotaja_vards }}
              </div>
              <div class="text-caption text-grey text-truncate">
                {{ user.epasts }}
              </div>
            </div>

            
            <div 
              class="ml-4 px-3 py-1 font-weight-bold text-white d-flex align-center justify-center" 
              style="background-color: #003D3A; border-radius: 20px; min-width: 65px; font-size: 0.9rem;"
            >
              {{ user.books_count }} gr.
            </div>
          </div>
          
          <div v-if="topUsers.length === 0" class="text-center text-grey py-8">
            Nav datu par lietotāju aktivitāti.
          </div>
        </v-card>
      </v-col>

    </v-row>

    
    <div v-else class="text-center py-12">
      <v-progress-circular indeterminate color="#003D3A" size="64"></v-progress-circular>
      <p class="mt-4">Ielādē grafikus...</p>
    </div>
  </v-container>
</template>

<script>
import VueApexCharts from "vue3-apexcharts";

export default {
  name: "AdminStatistics",
  components: {
    apexchart: VueApexCharts,
  },
  data() {
    return {
      loading: true,
      errorMsg: null,
      conversionRate: 0,
      topUsers: [],
      completionStats: [],
      downloadSeries: [],
      selectedPeriod: 30, 
      periodOptions: [
        { title: 'Pēdējās 7 dienas', value: 7 },
        { title: 'Pēdējās 14 dienas', value: 14 },
        { title: 'Pēdējās 30 dienas', value: 30 },
        { title: 'Pēdējās 90 dienas', value: 90 },
      ],
      downloadOptions: {
        chart: { id: "downloads-chart", toolbar: { show: false } },
        colors: ["#003D3A"],
        stroke: { curve: "smooth" },
        xaxis: { categories: [] },
        dataLabels: { enabled: false }
      },
      genreSeries: [],
      genreOptions: {
        labels: [],
        colors: ["#003D3A", "#1976d2", "#2e7d32", "#f57c00", "#c62828"],
        legend: { position: "bottom" }
      },
      userSeries: [],
      userOptions: {
        chart: { id: "users-chart", toolbar: { show: false } },
        colors: ["#1976d2"],
        xaxis: { categories: [] },
        plotOptions: { bar: { borderRadius: 4, columnWidth: "50%" } }
      }
    };
  },
  async mounted() {
    await this.fetchData();
  },
  methods: {
    async fetchData() {
      this.loading = true;
      this.errorMsg = null;
      
      try {
        const token = localStorage.getItem('auth_token');
        const response = await fetch(`/api/admin/charts-data?days=${this.selectedPeriod}`, {
          headers: { 
            'Authorization': 'Bearer ' + token,
            'Accept': 'application/json' 
          }
        });

        if (!response.ok) {
          throw new Error(`Servera kļūda: ${response.status}`);
        }

        const data = await response.json();

        if (data.success) {
          
          this.downloadOptions.xaxis.categories = data.downloads.map(item => item.date);
          this.downloadSeries = [{ name: 'Lejupielādes', data: data.downloads.map(item => item.count) }];

          this.genreOptions.labels = data.genres.map(item => item.genre);
          this.genreSeries = data.genres.map(item => item.count);

          this.userOptions.xaxis.categories = data.users.map(item => item.month);
          this.userSeries = [{ name: 'Lietotāji', data: data.users.map(item => item.count) }];
          
          this.conversionRate = data.conversion_rate;
          this.topUsers = data.top_users;
          this.completionStats = data.completion_stats;
        } else {
          this.errorMsg = "Neizdevās ielādēt datus.";
        }
      } catch (error) {
        console.error("Kļūda ielādējot statistikas datus:", error);
        this.errorMsg = "Kļūda savienojumā ar serveri: " + error.message;
      } finally {
        this.loading = false;
      }
    }
  }
};
</script>

<style scoped>
.custom-table {
  border-radius: 8px;
  overflow: hidden;
}

.custom-table th {
  background-color: #f5f5f5 !important; 
  border-bottom: 2px solid #e0e0e0 !important;
}

.custom-table tr {
  border-bottom: 1px solid #f0f0f0;
}

.custom-table tr:last-child {
  border-bottom: none;
}
</style>