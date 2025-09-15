using System;
using System.Collections.Generic;
using System.Globalization;
using System.Net.Http;
using System.Threading.Tasks;
using System.Windows;
using System.Windows.Controls;
using System.Windows.Data;
using Newtonsoft.Json.Linq;

namespace RYLWebshopApp
{
    public partial class FameRewardWindow : Window
    {
        private readonly HttpClient client = new HttpClient();
        private int UID;
        private string CharCID;
        private string apiFolder = "APIFameReward";

        public FameRewardWindow(int uid, string charCid)
        {
            InitializeComponent();
            UID = uid;
            CharCID = charCid;
            _ = LoadRewards();
        }
        private void CloseButton_Click(object sender, RoutedEventArgs e)
        {
            this.Close();
        }
        private async Task LoadRewards()
        {
            try
            {
                string url = $"http://31.58.143.7/{apiFolder}/get_fame_rewards.php?UID={UID}&CharCID={CharCID}";
                var response = await client.GetStringAsync(url);
                var j = JObject.Parse(response);

                if ((bool)j["success"])
                {
                    int currentFame = (int)j["currentFame"];
                    FameProgressBar.Value = currentFame;
                    FameProgressText.Text = $"{currentFame} / 1000000 Fame";

                    var rewards = j["rewards"].ToObject<List<FameReward>>();
                    RewardsList.ItemsSource = rewards;
                }
                else
                {
                    MessageBox.Show(j["message"]?.ToString() ?? "Failed to load rewards");
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show("Error loading rewards: " + ex.Message);
            }
        }

        private async void ClaimReward_Click(object sender, RoutedEventArgs e)
        {
            var btn = sender as Button;
            if (btn == null) return;
            var reward = btn.DataContext as FameReward;
            if (reward == null || reward.status != "available") return;

            var data = new { UID = UID, CharCID = CharCID };
            var content = new StringContent(
                Newtonsoft.Json.JsonConvert.SerializeObject(data),
                System.Text.Encoding.UTF8,
                "application/json"
            );

            try
            {
                string url = $"http://31.58.143.7/{apiFolder}/claim_fame_reward.php";
                var resp = await client.PostAsync(url, content);
                var respStr = await resp.Content.ReadAsStringAsync();
                var j = JObject.Parse(respStr);

                if ((bool)j["success"])
                {
                    MessageBox.Show(j["message"].ToString(), "Success", MessageBoxButton.OK, MessageBoxImage.Information);
                    await LoadRewards(); // refresh list
                }
                else
                {
                    MessageBox.Show(j["message"].ToString(), "Info", MessageBoxButton.OK, MessageBoxImage.Warning);
                }
            }
            catch (Exception ex)
            {
                MessageBox.Show("Error claiming reward: " + ex.Message);
            }
        }
    }

    public class FameReward
    {
        public int item_id { get; set; }
        public string item_name { get; set; }
        public string rarity { get; set; }
        public int fame_required { get; set; }
        public string image { get; set; }
        public string status { get; set; } // claimed / available / locked
    }

    // === Converter untuk butang Claim ===
    public class StatusToEnabledConverter : IValueConverter
    {
        public object Convert(object value, Type targetType, object parameter, CultureInfo culture)
        {
            return value != null && value.ToString() == "available";
        }

        public object ConvertBack(object value, Type targetType, object parameter, CultureInfo culture)
        {
            throw new NotImplementedException();
        }
    }
}
