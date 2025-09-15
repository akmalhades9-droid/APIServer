using Newtonsoft.Json.Linq;
using System;
using System.Collections.Generic;
using System.Net.Http;
using System.Threading.Tasks;
using System.Windows;

namespace RYLAdminApp
{
    public partial class MainWindow : Window
    {
        public MainWindow()
        {
            InitializeComponent();
            _ = LoadMailHistory();
        }

        private async void BtnSendMail_Click(object sender, RoutedEventArgs e)
        {
            string playerId = txtPlayerID.Text.Trim();
            string itemId = txtItemID.Text.Trim();
            string message = txtMessage.Text.Trim();

            if (string.IsNullOrEmpty(playerId) || string.IsNullOrEmpty(message))
            {
                MessageBox.Show("PlayerID and Message are required.");
                return;
            }

            // Validate admin credentials
            if (string.IsNullOrEmpty(AdminCredentials.Account) || string.IsNullOrEmpty(AdminCredentials.Password))
            {
                MessageBox.Show("Admin credentials not found. Please login again.");
                var loginWindow = new LoginWindow();
                loginWindow.Show();
                this.Close();
                return;
            }

            // Disable button during send
            btnSendMail.IsEnabled = false;
            lblResult.Text = "Sending mail...";

            var content = new FormUrlEncodedContent(new[]
            {
                new KeyValuePair<string, string>("PlayerID", playerId),
                new KeyValuePair<string, string>("ItemID", itemId),
                new KeyValuePair<string, string>("Message", message),
                new KeyValuePair<string, string>("account", AdminCredentials.Account),
                new KeyValuePair<string, string>("password", AdminCredentials.Password)
            });

            try
            {
                var response = await ApiClient.Client.PostAsync("admin_mailbox.php", content);
                var body = await response.Content.ReadAsStringAsync();

                if (!body.TrimStart().StartsWith("{"))
                {
                    lblResult.Text = "Invalid server response: " + body;
                    return;
                }

                var json = JObject.Parse(body);

                if (json["success"]?.ToObject<bool>() == true)
                {
                    lblResult.Text = "Success: " + json["message"]?.ToString();

                    // Clear form after successful send
                    txtPlayerID.Text = "";
                    txtItemID.Text = "";
                    txtMessage.Text = "";

                    // Refresh mail history
                    await LoadMailHistory();
                }
                else
                {
                    lblResult.Text = "Error: " + json["message"]?.ToString();
                }
            }
            catch (HttpRequestException ex)
            {
                lblResult.Text = "Network error: " + ex.Message;
            }
            catch (TaskCanceledException)
            {
                lblResult.Text = "Request timeout. Please try again.";
            }
            catch (Exception ex)
            {
                lblResult.Text = "Error: " + ex.Message;
            }
            finally
            {
                btnSendMail.IsEnabled = true;
            }
        }

        private async Task LoadMailHistory()
        {
            try
            {
                lblResult.Text = "Loading mail history...";

                var response = await ApiClient.Client.GetStringAsync("admin_mailbox_list.php");

                if (!response.TrimStart().StartsWith("{"))
                {
                    lblResult.Text = "Invalid server response when loading history";
                    return;
                }

                var json = JObject.Parse(response);

                if (json["success"]?.ToObject<bool>() == true)
                {
                    lstMailHistory.Items.Clear();

                    var mails = json["mails"] as JArray;
                    if (mails != null)
                    {
                        foreach (var mail in mails)
                        {
                            string item = $"[{mail["Date"]}] PlayerID:{mail["PlayerID"]}, ItemID:{mail["ItemID"]}, Msg:{mail["Message"]}, Claimed:{mail["Claimed"]}";
                            lstMailHistory.Items.Add(item);
                        }

                        lblResult.Text = $"Loaded {mails.Count} mail records";
                    }
                    else
                    {
                        lblResult.Text = "No mail records found";
                    }
                }
                else
                {
                    lblResult.Text = "Error loading mail: " + json["message"]?.ToString();
                }
            }
            catch (HttpRequestException ex)
            {
                lblResult.Text = "Network error loading mail: " + ex.Message;
            }
            catch (TaskCanceledException)
            {
                lblResult.Text = "Timeout loading mail history";
            }
            catch (Exception ex)
            {
                lblResult.Text = "Error loading mail: " + ex.Message;
            }
        }

        private async void BtnRefresh_Click(object sender, RoutedEventArgs e)
        {
            await LoadMailHistory();
        }

        protected override void OnClosed(EventArgs e)
        {
            base.OnClosed(e);
            ApiClient.Dispose();
        }
    }
}